<?php
/**
 * One message block for the whole site.
 *
 * Every error, confirmation and note is rendered by notice(), so the same kind
 * of problem always looks the same no matter which page raises it. The text
 * keeps the normal reading colour and only the icon carries the state colour,
 * which is why a message never looks like a different product.
 */

/** Inner markup of the icon that belongs to a message type. */
function notice_icon(string $type): string
{
    switch ($type) {
        case 'success':
            return '<path d="M20 6 9 17l-5-5"/>';
        case 'warning':
            return '<path d="M12 8v5"/><path d="M12 17h.01"/>'
                . '<path d="M10.3 4.2 2.5 18a1.9 1.9 0 0 0 1.7 2.9h15.6a1.9 1.9 0 0 0 1.7-2.9L13.7 4.2a1.9 1.9 0 0 0-3.4 0z"/>';
        case 'info':
            return '<circle cx="12" cy="12" r="9"/><path d="M12 16v-5"/><path d="M12 8h.01"/>';
        default: // error
            return '<circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><path d="M12 16h.01"/>';
    }
}

/**
 * Prints a message block.
 *
 * @param string $type    error | success | warning | info
 * @param string $message Text, escaped unless $options['raw'] is true.
 * @param array  $options id (string), attributes (pre-escaped string), raw (bool), role (string)
 */
function notice(string $type, string $message, array $options = []): void
{
    if (!in_array($type, ['error', 'success', 'warning', 'info'], true)) {
        $type = 'error';
    }

    $id = isset($options['id']) ? ' id="' . esc($options['id']) . '"' : '';
    $attributes = isset($options['attributes']) ? ' ' . $options['attributes'] : '';
    $role = $options['role'] ?? ($type === 'error' ? 'alert' : 'status');
    $text = empty($options['raw']) ? esc($message) : $message;
    ?>
    <div class="notice notice-<?php echo $type; ?>"<?php echo $id . $attributes; ?> role="<?php echo esc($role); ?>">
        <span class="notice-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?php echo notice_icon($type); ?></svg></span>
        <p class="notice-text"><?php echo $text; ?></p>
    </div>
    <?php
}
