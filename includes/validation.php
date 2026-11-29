<?php
/**
 * Server-side validation rules (section 4 and 5 of the handout).
 * Every function returns an error message or null when the value is valid.
 */
require_once __DIR__ . '/app_config.php';

function validate_username(string $username): ?string
{
    if ($username === '') {
        return 'Username is required.';
    }
    if (!preg_match('/^[A-Za-z][A-Za-z0-9]*$/', $username)) {
        return 'Username must start with a letter and contain letters and digits only.';
    }
    $length = strlen($username);
    if ($length < MIN_USERNAME_LENGTH) {
        return 'Username must be at least ' . MIN_USERNAME_LENGTH . ' characters.';
    }
    if ($length > MAX_USERNAME_LENGTH) {
        return 'Username must be at most ' . MAX_USERNAME_LENGTH . ' characters.';
    }
    return null;
}

function validate_id_number(string $id): ?string
{
    if ($id === '') {
        return 'ID Number is required.';
    }
    // Numbers only: a letter is named as such instead of hiding behind the
    // format rule, and a space is refused outright (so no double spacing either).
    if (preg_match('/[A-Za-z]/', $id)) {
        return 'ID Number must contain numbers only. Letters are not allowed.';
    }
    if (strpos($id, ' ') !== false) {
        return 'ID Number must not contain spaces.';
    }
    if (!preg_match('/^\d{4}-\d{4}$/', $id)) {
        return 'ID Number must follow the format xxxx-xxxx.';
    }
    return null;
}

function validate_name(string $value, string $label, bool $required = true): ?string
{
    if ($value === '') {
        return $required ? "{$label} is required." : null;
    }
    // A lower-case start is reported first, so the reason the input is refused
    // is clear even when the value is still only one letter long.
    if (preg_match('/^[a-z]/', $value)) {
        return 'First letter of your name must be capital.';
    }
    if (mb_strlen($value) < 2) {
        return "{$label} must be at least 2 characters.";
    }
    if (mb_strlen($value) > MAX_NAME_LENGTH) {
        return "{$label} must be at most " . MAX_NAME_LENGTH . ' characters.';
    }
    if (preg_match('/[0-9]/', $value)) {
        return "Numbers are not allowed in {$label}.";
    }
    if (preg_match('/[^A-Za-z ]/', $value)) {
        return "Special characters are not allowed in {$label}.";
    }
    if (strpos($value, '  ') !== false) {
        return 'Double space is not allowed.';
    }
    if ($value === mb_strtoupper($value) && preg_match('/[A-Z]/', $value)) {
        return 'Do not use all capital letters.';
    }
    if (preg_match('/([A-Za-z])\1\1/', $value)) {
        return 'Three consecutive identical letters are not allowed.';
    }
    if (!preg_match('/^[A-Z][a-z]*(?: [A-Z][a-z]*)*$/', $value)) {
        return 'First letter of your name must be capital.';
    }
    return null;
}

// Middle Name is optional, but it is still a name: a capital first letter and
// Title Case are required. Digits and symbols are refused as well.
function validate_middle_name(string $value): ?string
{
    if ($value === '') {
        return null;
    }
    if (preg_match('/^[a-z]/', $value)) {
        return 'Middle Name must start with a capital letter.';
    }
    if (mb_strlen($value) < 2) {
        return 'Middle Name must be at least 2 characters.';
    }
    if (preg_match('/[0-9]/', $value)) {
        return 'Numbers are not allowed in Middle Name.';
    }
    if (preg_match('/[^A-Za-z ]/', $value)) {
        return 'Special characters are not allowed in Middle Name.';
    }
    if (strpos($value, '  ') !== false) {
        return 'Double space is not allowed.';
    }
    if (preg_match('/([A-Za-z])\1\1/', $value)) {
        return 'Three consecutive identical letters are not allowed.';
    }
    if (mb_strlen($value) > MAX_NAME_LENGTH) {
        return 'Middle Name must be at most ' . MAX_NAME_LENGTH . ' characters.';
    }
    if (!preg_match('/^[A-Z][a-z]*(?: [A-Z][a-z]*)*$/', $value)) {
        return 'Middle Name must be in Title Case.';
    }
    return null;
}

function validate_extension(string $value): ?string
{
    if ($value === '') {
        return null;
    }
    // The dropdown sends "Jr." and "Sr." with their period, while "Other"
    // carries values such as "III". Allow the final period, then require a
    // capital first letter like every other name field.
    if (!preg_match('/^[A-Za-z]{1,5}\.?$/', $value)) {
        return 'Name Extension may contain letters only.';
    }
    if (!preg_match('/^[A-Z]/', $value)) {
        return 'Name Extension must start with a capital letter.';
    }
    return null;
}

function validate_birthdate(string $value): array
{
    if ($value === '') {
        return ['Birthdate is required.', null];
    }
    $date = DateTime::createFromFormat('Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value) {
        return ['Please enter a valid birthdate.', null];
    }
    $today = new DateTime('today');
    if ($date > $today) {
        return ['A birthdate in the future is not allowed.', null];
    }
    $age = $today->diff($date)->y;
    if ($age < 18) {
        return ['You must be at least 18 years old to register.', $age];
    }
    return [null, $age];
}

function validate_email_field(string $email): ?string
{
    if ($email === '') {
        return 'Email is required.';
    }
    if (strlen($email) > 100) {
        return 'Email must be at most 100 characters.';
    }
    if (strpos($email, ' ') !== false) {
        return 'Email must not contain spaces.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Please enter a valid email address.';
    }
    return null;
}

function validate_purok_street(string $value): ?string
{
    if ($value === '') {
        return 'Purok / Street is required.';
    }
    if (preg_match('/^[a-z]/', $value)) {
        return 'Purok / Street must start with a capital letter.';
    }
    if (strlen($value) < 3 || strlen($value) > 50) {
        return 'Purok / Street must be 3 to 50 characters.';
    }
    if (!preg_match('/^[A-Za-z0-9 ]+$/', $value)) {
        return 'Purok / Street may contain letters, digits and spaces only.';
    }
    if (strpos($value, '  ') !== false) {
        return 'Double space is not allowed.';
    }
    return null;
}

function validate_titlecase(string $value, string $label): ?string
{
    if ($value === '') {
        return "{$label} is required.";
    }
    if (preg_match('/^[a-z]/', $value)) {
        return "{$label} must start with a capital letter.";
    }
    if (strlen($value) < 2 || strlen($value) > 50) {
        return "{$label} must be 2 to 50 characters.";
    }
    if (!preg_match('/^[A-Za-z ]+$/', $value)) {
        return "{$label} may contain letters and spaces only.";
    }
    if (strpos($value, '  ') !== false) {
        return 'Double space is not allowed.';
    }
    // Real place names keep their connector words small - "Agusan del Norte",
    // "Davao de Oro" - so those few may stay lowercase after the first word.
    if (!preg_match('/^[A-Z][a-z]*(?: (?:[A-Z][a-z]*|del|de|la|ng))*$/', $value)) {
        return "{$label} must be in Title Case.";
    }
    return null;
}

function validate_zip(string $value): ?string
{
    if ($value === '') {
        return 'ZIP Code is required.';
    }
    if (!preg_match('/^\d{4}$/', $value)) {
        return 'ZIP Code must be exactly 4 digits.';
    }
    return null;
}

function validate_jersey(string $value): ?string
{
    if ($value === '') {
        return 'Jersey Number is required.';
    }
    if (!preg_match('/^\d{1,2}$/', $value)) {
        return 'Jersey Number must be 1 or 2 digits.';
    }
    return null;
}

function validate_emergency_contact(string $value): ?string
{
    if ($value === '') {
        return 'Emergency Contact Number is required.';
    }
    if (!preg_match('/^09\d{9}$/', $value)) {
        return 'Contact number must be 11 digits and start with 09.';
    }
    return null;
}

function validate_gov_id(string $value): ?string
{
    if ($value === '') {
        return 'Government ID is required.';
    }
    if (!preg_match('/^\d{4}-\d{4}-\d{4}$/', $value)) {
        return 'Government ID must follow the format xxxx-xxxx-xxxx.';
    }
    return null;
}

function validate_password(string $password): ?string
{
    if ($password === '') {
        return 'Password is required.';
    }
    // No field on the registration form may carry two spaces in a row.
    if (strpos($password, '  ') !== false) {
        return 'Double space is not allowed.';
    }
    if (strlen($password) < MIN_PASSWORD_LENGTH) {
        return 'Password must be at least ' . MIN_PASSWORD_LENGTH . ' characters.';
    }
    if (strlen($password) > 64) {
        return 'Password must be at most 64 characters.';
    }
    // "Weak cannot be submitted" - and Weak is decided by the same rule the
    // meter shows, so the browser and the server cannot disagree.
    if (password_strength($password) === 'Weak') {
        return 'Password is too weak. Use letters and numbers.';
    }
    return null;
}

function validate_skill_level(?string $value): ?string
{
    if ($value === null || $value === '') {
        return 'Please choose your skill level.';
    }
    if (!in_array($value, SKILL_LEVELS, true)) {
        return 'Please select a valid skill level.';
    }
    return null;
}

function validate_answer(string $value, string $label): ?string
{
    if ($value === '') {
        return "{$label} is required.";
    }
    if (mb_strlen($value) < 2 || mb_strlen($value) > 50) {
        return "{$label} must be 2 to 50 characters.";
    }
    if (!preg_match('/^[A-Za-z ]+$/', $value)) {
        return "{$label} may contain letters and spaces only.";
    }
    if (strpos($value, '  ') !== false) {
        return 'Double space is not allowed.';
    }
    return null;
}
