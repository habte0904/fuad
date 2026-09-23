<?php
function validateEthiopianPhoneNumber($phoneNumber) {
    // Trim whitespace
    $phoneNumber = trim($phoneNumber);

    // Check if the phone number starts with '0' or '+251'
    if (strpos($phoneNumber, '0') === 0) {
        // Must be exactly 10 digits long
        if (strlen($phoneNumber) === 10 && ctype_digit($phoneNumber)) {
            return true; // Valid phone number
        }
    } elseif (strpos($phoneNumber, '+251') === 0) {
        // Must be exactly 13 characters long
        if (strlen($phoneNumber) === 13 && ctype_digit(substr($phoneNumber, 5))) {
            return true; // Valid phone number
        }
    }

    return false; // Invalid phone number
}

// Example usage
$phoneNumber1 = "0912345678"; // Valid
$phoneNumber2 = "+251912345678"; // Valid
$phoneNumber3 = "091234567"; // Invalid
$phoneNumber4 = "+25191234"; // Invalid

echo validateEthiopianPhoneNumber($phoneNumber1) ? "Valid" : "Invalid"; // Output: Valid
echo "\n";
echo validateEthiopianPhoneNumber($phoneNumber2) ? "Valid" : "Invalid"; // Output: Valid
echo "\n";
echo validateEthiopianPhoneNumber($phoneNumber3) ? "Valid" : "Invalid"; // Output: Invalid
echo "\n";
echo validateEthiopianPhoneNumber($phoneNumber4) ? "Valid" : "Invalid"; // Output: Invalid
?>