<?php

// Навчальний приклад: клас перевіряє дані форми перед записом у MySQL.
// Вимога DWP Security: перевіряємо дані на сервері, навіть якщо HTML уже має required.
class ContentValidator
{
    public function validate(string $key, array $fields, array $input): array
    {
        $values = [];
        foreach ($fields as $col => $type) {
            if (isset($input[$col]) && !is_scalar($input[$col])) {
                throw new RuntimeException("Use a single value for each field.");
            }
            $value = trim((string) ($input[$col] ?? ""));
            if ($value === "" && $col !== "TrailerLink") {
                throw new RuntimeException("Complete all required fields.");
            }
            if ($type === "email" && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException("Enter a valid email.");
            }
            if ($type === "number" && (!is_numeric($value) || (float) $value < 0)) {
                throw new RuntimeException("Use a positive number.");
            }
            if (
                $type === "date" &&
                (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ||
                    date("Y-m-d", strtotime($value)) !== $value)
            ) {
                throw new RuntimeException("Use a valid date.");
            }
            if ($type === "time" && !preg_match('/^\d{2}:[0-5]\d(:[0-5]\d)?$/', $value)) {
                throw new RuntimeException("Use a time in HH:MM format.");
            }
            if (
                $col === "TrailerLink" &&
                $value &&
                !preg_match('~^https://www.youtube.com/embed/[A-Za-z0-9_-]+$~', $value)
            ) {
                throw new RuntimeException(
                    "Use a YouTube embed URL, or leave the trailer empty."
                );
            }
            if (in_array($type, ["movie", "hall", "genre", "version"], true) && !ctype_digit($value)) {
                throw new RuntimeException("Choose a valid item from the list.");
            }
            $values[] = $value;
        }
        if ($key === "movies" && (int) ($input["Year"] ?? 0) < 1888) {
            throw new RuntimeException("Enter a valid release year.");
        }
        if ($key === "movies" && minutes($input["Duration"]) < 1) {
            throw new RuntimeException("A film duration must be greater than zero.");
        }
        return $values;
    }
}
