<?php
/**
 * Contact form submission, newsletter signup.
 */

declare(strict_types=1);

namespace Controllers\Public;

use Core\Controller;
use Core\Validator;

final class ContactController extends Controller
{
    public function submit(): string
    {
        $request = app()->request();
        $wantsJson = $request->wantsJson();
        $data = $request->all();

        // Honeypot
        if (!empty($data['website'])) {
            if ($wantsJson) {
                app()->response()->json(['ok' => true, 'message' => 'Thank you.']);
            }
            return app()->redirect('/contact');
        }

        // Simple flood control: 3 submissions per 10 minutes per IP
        $recent = (int) $this->db()->scalar(
            'SELECT COUNT(*) FROM messages WHERE ip_address = ? AND created_at >= ?',
            [$request->ip(), date('Y-m-d H:i:s', time() - 600)],
            0
        );
        if ($recent >= 3) {
            if ($wantsJson) {
                app()->response()->json(['ok' => false, 'message' => 'Too many messages from this address. Please try again later.'], 429);
            }
            flash('error', 'Too many messages from this address. Please try again later.');
            return app()->redirect('/contact');
        }

        $validator = Validator::make($data, [
            'name' => 'required|max:150',
            'email' => 'required|email|max:190',
            'phone' => 'max:40',
            'company' => 'max:190',
            'subject' => 'max:190',
            'message' => 'required|min:10|max:5000',
            'consent' => 'required',
        ]);
        if ($validator->fails()) {
            if ($wantsJson) {
                app()->response()->json(['ok' => false, 'message' => $validator->firstError(), 'errors' => array_map(static fn ($e) => $e[0], $validator->errors())], 422);
            }
            $_SESSION['_contact_errors'] = $validator->errorList();
            app()->session()->flashOldInput($data);
            return app()->redirect('/contact');
        }

        $id = $this->db()->insert('messages', [
            'name' => trim((string) $data['name']),
            'email' => trim((string) $data['email']),
            'phone' => trim((string) ($data['phone'] ?? '')) ?: null,
            'company' => trim((string) ($data['company'] ?? '')) ?: null,
            'subject' => trim((string) ($data['subject'] ?? '')) ?: 'Website enquiry',
            'message' => trim((string) $data['message']),
            'budget' => trim((string) ($data['budget'] ?? '')) ?: null,
            'service_interest' => trim((string) ($data['service_interest'] ?? '')) ?: null,
            'status' => 'new',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        app()->audit()->record('contact.message_received', 'message', $id, []);

        // Notify the site owner (best effort)
        if (setting('site.mail_notifications', true) !== false) {
            $to = (string) setting('site.email', '');
            if ($to !== '' && app()->security()->validateEmail($to)) {
                try {
                    app()->mailer()->send($to, 'New enquiry: ' . trim((string) ($data['subject'] ?? 'Website enquiry')), app()->view()->render('emails/contact', [
                        'name' => $data['name'], 'email' => $data['email'], 'message' => $data['message'],
                    ]));
                } catch (\Throwable $e) {
                    app()->log()->warning('Contact notification email failed: ' . $e->getMessage());
                }
            }
        }

        $successMessage = (string) t('contact.success', 'Thank you — your message has been received. I will reply within two business days.');

        if ($wantsJson) {
            app()->response()->json(['ok' => true, 'message' => $successMessage]);
        }
        $_SESSION['_contact_success'] = $successMessage;
        return app()->redirect('/contact');
    }

    public function newsletter(): string
    {
        $request = app()->request();
        $email = strtolower(trim((string) $request->input('email', '')));
        if (!app()->security()->validateEmail($email)) {
            app()->response()->json(['ok' => false, 'message' => 'Enter a valid email address.'], 422);
        }
        $existing = $this->db()->first('SELECT id, status FROM newsletter_subscribers WHERE email = ?', [$email]);
        if ($existing === null) {
            $this->db()->insert('newsletter_subscribers', [
                'email' => $email,
                'status' => 'subscribed',
                'token' => bin2hex(random_bytes(16)),
                'ip_address' => $request->ip(),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } elseif ($existing['status'] === 'unsubscribed') {
            $this->db()->update('newsletter_subscribers', ['status' => 'subscribed'], 'id = ?', [(int) $existing['id']]);
        }
        app()->response()->json(['ok' => true, 'message' => 'Subscribed. Thank you for following the work.']);
    }
}
