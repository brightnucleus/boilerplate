<?php
/**
 * Bright Nucleus Boilerplate.
 *
 * @package   BrightNucleus\Boilerplate
 * @author    Alain Schlesser <alain.schlesser@gmail.com>
 * @license   MIT
 * @link      http://www.brightnucleus.com/
 * @copyright 2016 Alain Schlesser, Bright Nucleus
 */

namespace BrightNucleus\Boilerplate\Scripts;

use BrightNucleus\Exception\InvalidArgumentException;

/**
 * Class Validation.
 *
 * @since   0.1.0
 *
 * @package BrightNucleus\Boilerplate\Scripts
 * @author  Alain Schlesser <alain.schlesser@gmail.com>
 */
class Validation
{

    /**
     * Verify that a string is in PascalCase or throw an Exception.
     *
     * @since 0.1.0
     *
     * @param string $string The string to validate.
     *
     * @return string The validated string.
     * @throws InvalidArgumentException If the string is not in PascalCase.
     */
    public static function validatePascalCase($string)
    {
        if (preg_match('/^[A-Z][a-zA-Z0-9]*$/D', $string)) {
            return (string)$string;
        }

        throw new InvalidArgumentException(
            sprintf(
                'Provided string "%1$s" was not in PascalCase.',
                $string
            )
        );
    }

    /**
     * Verify that a string is in lowercase or throw an Exception.
     *
     * @since 0.1.0
     *
     * @param string $string The string to validate.
     *
     * @return string The validated string.
     * @throws InvalidArgumentException If the string is not in lowercase.
     */
    public static function validateLowerCase($string)
    {
        if (preg_match('/^[a-z0-9]+(?:[._-][a-z0-9]+)*$/D', $string)) {
            return (string)$string;
        }

        throw new InvalidArgumentException(
            sprintf(
                'Provided string "%1$s" was not in lowercase.',
                $string
            )
        );
    }

    /**
     * Verify that a string is trimmed or throw an Exception.
     *
     * @since 0.1.0
     *
     * @param string $string The string to validate.
     *
     * @return string The validated string.
     * @throws InvalidArgumentException If the string is not trimmed.
     */
    public static function validateTrimmed($string)
    {
        if ($string !== '' && SetupHelper::trim($string) === $string && !preg_match('~[\x00-\x1f]~', $string)) {
            return (string)$string;
        }

        throw new InvalidArgumentException(
            sprintf(
                'Provided string "%1$s" must be a nonempty, trimmed line of text.',
                $string
            )
        );
    }

    public static function validatePhpVersion($string)
    {
        if (!preg_match('/^[1-9][0-9]*\.(?:0|[1-9][0-9]*)$/D', $string)
            || version_compare($string, '8.1', '<') || version_compare($string, PHP_VERSION, '>')) {
            throw new InvalidArgumentException('Choose a PHP version from 8.1 through the current PHP CLI.');
        }

        return $string;
    }

    /**
     * Verify that a string is an email or throw an Exception.
     *
     * @since 0.1.0
     *
     * @param string $string The string to validate.
     *
     * @return string The validated string.
     * @throws InvalidArgumentException If the string is not an email.
     */
    public static function validateEmail($string)
    {
        if (filter_var($string, FILTER_VALIDATE_EMAIL)) {
            return (string)$string;
        }

        throw new InvalidArgumentException(
            sprintf(
                'Provided string "%1$s" was not a valid email.',
                $string
            )
        );
    }

    /**
     * Verify that a string is a URL or throw an Exception.
     *
     * @since 0.1.0
     *
     * @param string $string The string to validate.
     *
     * @return string The validated string.
     * @throws InvalidArgumentException If the string is not a URL.
     */
    public static function validateURL($string)
    {
        if (filter_var($string, FILTER_VALIDATE_URL)
            && in_array(parse_url($string, PHP_URL_SCHEME), ['http', 'https'], true)) {
            return (string)$string;
        }

        throw new InvalidArgumentException(
            sprintf(
                'Provided string "%1$s" was not a valid URL.',
                $string
            )
        );
    }

    /**
     * Verify that a string is a year or year range or throw an Exception.
     *
     * @since 0.1.0
     *
     * @param string $string The string to validate.
     *
     * @return string The validated string.
     * @throws InvalidArgumentException If the string is not a year or year range.
     */
    public static function validateYear($string)
    {
        if (preg_match('/^([0-9]{4})(?: ?[-,] ?([0-9]{4}))?$/D', $string, $years)
            && (!isset($years[2]) || $years[1] <= $years[2])) {
            return (string)$string;
        }

        throw new InvalidArgumentException(
            sprintf(
                'Provided string "%1$s" was not a valid year or year range.',
                $string
            )
        );
    }

    /**
     * Verify that a string is a date or throw an Exception.
     *
     * @since 0.1.0
     *
     * @param string $string The string to validate.
     *
     * @return string The validated string.
     * @throws InvalidArgumentException If the string is not a date.
     */
    public static function validateDate($string)
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $string, $parts)
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            return (string)$string;
        }

        throw new InvalidArgumentException(
            sprintf(
                'Provided string "%1$s" was not a valid date.',
                $string
            )
        );
    }
}
