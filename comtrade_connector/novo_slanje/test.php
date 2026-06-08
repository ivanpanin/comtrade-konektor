<?php
$messageText = "%C5%A1-%C4%87-%C4%8D-%C4%91-%C5%BE";

// Check if input string is set and not empty
if (isset($messageText) && !empty($messageText)) {
    // Decode the percent-encoded string
    $decodedMessageText = urldecode($messageText);
    
    // Check if the output is set and not empty
    if (isset($decodedMessageText) && !empty($decodedMessageText)) {
        echo "before: " . $messageText . "\n";
        echo "after: " . $decodedMessageText . "\n";
    } else {
        echo "Decoding failed or resulted in an empty string.\n";
    }
} else {
    echo "Input string is not set or is empty.\n";
}
?>
