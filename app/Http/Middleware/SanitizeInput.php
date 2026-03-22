<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sanitize text inputs to strip dangerous HTML/JS.
 * Allows safe tags in designated "rich text" fields (e.g. news content, gig descriptions).
 */
class SanitizeInput
{
    /**
     * Fields that may contain intentional HTML (rich text).
     * These get sanitized with allowed tags instead of full stripping.
     */
    private const RICH_TEXT_FIELDS = ['content', 'description', 'delivery_message'];

    /**
     * Safe HTML tags allowed in rich-text fields.
     */
    private const ALLOWED_TAGS = '<h1><h2><h3><h4><h5><h6><p><br><hr><strong><b><em><i><u><s><del><ul><ol><li><div><span><a><blockquote><pre><code>';

    public function handle(Request $request, Closure $next): Response
    {
        $input = $request->all();
        $sanitized = $this->sanitizeArray($input);
        $request->merge($sanitized);

        return $next($request);
    }

    private function sanitizeArray(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->sanitizeArray($value);
            } elseif (is_string($value)) {
                if (in_array($key, self::RICH_TEXT_FIELDS, true)) {
                    // Allow safe formatting tags, strip everything else
                    $data[$key] = strip_tags($value, self::ALLOWED_TAGS);
                } else {
                    // Strip ALL HTML tags from regular text fields
                    $data[$key] = strip_tags($value);
                }
            }
        }

        return $data;
    }
}
