<?php

declare(strict_types=1);

/**
 * Transactional email.
 *
 * Mail is sent through the Brevo (formerly Sendinblue) REST API. The API key
 * is read from the environment; there is no fallback for it, because sending
 * mail with a hardcoded key would leak the key and fail silently.
 */

const BREVO_API_URL = 'https://api.brevo.com/v3/smtp/email';

/**
 * The configured Brevo API key.
 *
 * @throws RuntimeException when the key is not configured
 */
function brevoApiKey(): string
{
  $key = getenv('BREVO_API_KEY');
  if ($key === false || trim($key) === '') {
    throw new RuntimeException(
      'BREVO_API_KEY is not configured. Add it to .env to send transactional email.'
    );
  }
  return trim($key);
}

/**
 * Sends an HTML email.
 *
 * @return bool true when the mail was accepted by the provider
 */
function sendMail(string $toEmail, string $subject, string $htmlBody): bool
{
  try {
    $apiKey = brevoApiKey();
  } catch (RuntimeException $e) {
    if (function_exists('writeLog')) writeLog($e->getMessage());
    return false;
  }

  $payload = [
    'subject' => $subject,
    'htmlContent' => $htmlBody,
    'to' => [['email' => $toEmail]],
  ];

  // The sender is optional: when it is not configured the provider uses the
  // default sender of the account.
  $fromEmail = getenv('MAIL_FROM_EMAIL');
  if ($fromEmail !== false && trim($fromEmail) !== '') {
    $sender = ['email' => trim($fromEmail)];
    $fromName = getenv('MAIL_FROM_NAME');
    if ($fromName !== false && trim($fromName) !== '') {
      $sender['name'] = trim($fromName);
    }
    $payload['sender'] = $sender;
  }

  $curl = curl_init(BREVO_API_URL);
  curl_setopt_array($curl, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_HTTPHEADER => [
      'api-key: ' . $apiKey,
      'Content-Type: application/json',
      'Accept: application/json',
    ],
    CURLOPT_POSTFIELDS => json_encode($payload),
  ]);

  $response = curl_exec($curl);
  $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
  $error = curl_error($curl);
  curl_close($curl);

  if ($response === false || $error !== '') {
    if (function_exists('writeLog')) writeLog('Mail request failed: ' . $error);
    return false;
  }

  if ($status < 200 || $status >= 300) {
    if (function_exists('writeLog')) writeLog('Mail request failed (' . $status . '): ' . (string)$response);
    return false;
  }

  return true;
}
