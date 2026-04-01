<?php

namespace Zaptilo\WhatsApp;

/**
 * Zaptilo WhatsApp Business API Client
 *
 * Send WhatsApp messages using Zaptilo's pay-as-you-go platform.
 *
 * Usage:
 *   $zaptilo = new \Zaptilo\WhatsApp\Zaptilo('YOUR_API_TOKEN');
 *   $zaptilo->sendMessage('919876543210', 'Hello from Zaptilo!');
 *
 * @see https://zaptilo.ai/developers
 */
class Zaptilo
{
    private string $token;
    private string $baseUrl;
    private int $timeout;

    /**
     * @param string $token   API token from Zaptilo dashboard
     * @param string $baseUrl Base URL (default: https://zaptilo.ai)
     * @param int    $timeout Request timeout in seconds (default: 30)
     */
    public function __construct(string $token, string $baseUrl = 'https://zaptilo.ai', int $timeout = 30)
    {
        $this->token = $token;
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->timeout = $timeout;
    }

    /**
     * Send a text message
     *
     * @param string $number  Phone number with country code (e.g. "919876543210")
     * @param string $message Message text
     * @return array API response
     * @throws ZaptiloException
     */
    public function sendMessage(string $number, string $message): array
    {
        return $this->request('POST', '/api/send', [
            'number'  => $number,
            'message' => $message,
        ]);
    }

    /**
     * Send a media message (image, video, document)
     *
     * @param string $number    Phone number with country code
     * @param string $mediaUrl  Public URL of the media file
     * @param string $mediaType Type: "image", "video", or "document"
     * @param string $caption   Optional caption
     * @return array API response
     * @throws ZaptiloException
     */
    public function sendMedia(string $number, string $mediaUrl, string $mediaType, string $caption = ''): array
    {
        $payload = [
            'number'     => $number,
            'media_url'  => $mediaUrl,
            'media_type' => $mediaType,
        ];

        if ($caption !== '') {
            $payload['caption'] = $caption;
        }

        return $this->request('POST', '/api/send/media', $payload);
    }

    /**
     * Send a template message
     *
     * @param string $number       Phone number with country code
     * @param string $templateName Approved template name
     * @param string $language     Language code (e.g. "en")
     * @param array  $bodyValues   Template body parameter values
     * @param array  $headerValues Template header parameter values
     * @return array API response
     * @throws ZaptiloException
     */
    public function sendTemplate(
        string $number,
        string $templateName,
        string $language = 'en',
        array $bodyValues = [],
        array $headerValues = []
    ): array {
        $payload = [
            'number'        => $number,
            'template_name' => $templateName,
            'language'      => $language,
        ];

        if (!empty($bodyValues)) {
            $payload['body_values'] = $bodyValues;
        }

        if (!empty($headerValues)) {
            $payload['header_values'] = $headerValues;
        }

        return $this->request('POST', '/api/send/template', $payload);
    }

    /**
     * List all approved message templates
     *
     * @return array API response with templates
     * @throws ZaptiloException
     */
    public function getTemplates(): array
    {
        return $this->request('GET', '/api/templates');
    }

    /**
     * Get current credit balance
     *
     * @return array API response with balance
     * @throws ZaptiloException
     */
    public function getBalance(): array
    {
        return $this->request('GET', '/api/balance');
    }

    /**
     * Verify API token and subscription status
     *
     * @return array API response
     * @throws ZaptiloException
     */
    public function verify(): array
    {
        return $this->request('GET', '/api/verify');
    }

    /**
     * Make an authenticated API request
     *
     * @param string     $method   HTTP method (GET, POST)
     * @param string     $endpoint API endpoint path
     * @param array|null $data     Request body for POST requests
     * @return array Decoded JSON response
     * @throws ZaptiloException
     */
    private function request(string $method, string $endpoint, ?array $data = null): array
    {
        $url = $this->baseUrl . $endpoint;

        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $this->token,
                'Content-Type: application/json',
                'Accept: application/json',
            ],
        ]);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if ($data !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            }
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);

        curl_close($ch);

        if ($error) {
            throw new ZaptiloException('cURL error: ' . $error);
        }

        $decoded = json_decode($response, true);

        if ($httpCode >= 400) {
            $message = $decoded['message'] ?? 'API request failed with status ' . $httpCode;
            throw new ZaptiloException($message, $httpCode);
        }

        return $decoded ?? [];
    }
}
