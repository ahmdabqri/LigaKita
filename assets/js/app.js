/*
 * ============================================================================
 *  LigaKita shared JavaScript (loaded on every logged-in page by footer.php)
 * ============================================================================
 *  Scripts used by one page only are written at the bottom of that page,
 *  inside <script> (look for the last [letter] section of the page).
 *
 *  makePassword()  Module 1.0, lk_1002 Team manager accounts
 *                  (Generate button for the temporary password)
 * ============================================================================
 */

/** Random 10-character password without look-alike characters. */
function makePassword() {
    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
    const bytes = new Uint32Array(10);
    crypto.getRandomValues(bytes);
    return Array.from(bytes, b => chars[b % chars.length]).join('');
}
