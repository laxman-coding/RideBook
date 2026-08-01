<?php
/**
 * Shared view helpers.
 */

/**
 * Escape a value for safe output inside HTML.
 *
 * Use this on EVERY variable that reaches the page — including values read
 * back from the database, since those may have originated as user input.
 */
function h($value)
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Escape a value for safe embedding inside a JavaScript literal.
 *
 * json_encode handles quotes, backslashes and unicode; the extra flags stop a
 * payload from breaking out of an inline <script> block via "</script>".
 * The result includes its own surrounding quotes, so write:
 *     const from = <?= js($from) ?>;   // not "<?= js($from) ?>"
 */
function js($value)
{
    return json_encode(
        $value,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
    );
}
