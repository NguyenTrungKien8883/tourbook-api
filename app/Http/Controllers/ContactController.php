<?php

namespace App\Http\Controllers;

use App\Mail\ContactMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

class ContactController extends Controller
{
    public function sendContact(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:191',
            'phone' => 'nullable|string|max:20',
            'subject' => 'required|string|max:255',
            'message' => 'required|string|max:2000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $contactData = [
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'subject' => $request->subject,
                'message' => $request->message,
            ];

            \Log::info('=== CONTACT EMAIL DEBUG START ===');
            \Log::info('Contact data received:', $contactData);
            \Log::info('Mail configuration:', [
                'driver' => config('mail.default'),
                'host' => config('mail.mailers.smtp.host'),
                'port' => config('mail.mailers.smtp.port'),
                'username' => config('mail.mailers.smtp.username'),
                'encryption' => config('mail.mailers.smtp.encryption'),
            ]);

            // Test tạo ContactMail object
            \Log::info('Creating ContactMail object...');
            $mail = new ContactMail($contactData);
            \Log::info('ContactMail object created successfully');

            // Test content method
            \Log::info('Testing content method...');
            $content = $mail->content();
            \Log::info('Content method works');

            // Test envelope method
            \Log::info('Testing envelope method...');
            $envelope = $mail->envelope();
            \Log::info('Envelope method works');

            // Gửi email cho admin (thien1352004@gmail.com)
            \Log::info('Sending email to thien1352004@gmail.com...');
            Mail::to('hau69710@gmail.com')->send($mail);
            \Log::info('Email sent successfully!');

            \Log::info('=== CONTACT EMAIL DEBUG END ===');

            return response()->json([
                'success' => true,
                'message' => 'Tin nhắn đã được gửi thành công! Chúng tôi sẽ phản hồi sớm nhất có thể.'
            ]);

        } catch (\Exception $e) {
            \Log::error('=== CONTACT EMAIL ERROR ===');
            \Log::error('Error message:', ['error' => $e->getMessage()]);
            \Log::error('Error file:', ['file' => $e->getFile()]);
            \Log::error('Error line:', ['line' => $e->getLine()]);
            \Log::error('Error trace:', ['trace' => $e->getTraceAsString()]);
            \Log::error('Contact data:', $contactData ?? null);
            \Log::error('=== END CONTACT EMAIL ERROR ===');

            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi gửi tin nhắn. Vui lòng thử lại sau.',
                'debug' => [
                    'error' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine()
                ]
            ], 500);
        }
    }
}
