<?php
/**
 * CSV to MySQL Importer
 *
 * This script reads a CSV file and imports its data into a MySQL database table.
 *
 * Usage: php csv_to_mysql.php
 *
 * Configuration: Update the database credentials and settings below before running.
 */

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
define('DB_NAME', 'your_database');
define('DB_TABLE', 'imported_data');

// CSV File Configuration
define('CSV_FILE', 'data.csv');
define('CSV_DELIMITER', ',');
define('CSV_ENCLOSURE', '"');
define('CSV_ESCAPE', '\\');

// Import Options
define('HAS_HEADER_ROW', true);  // Set to false if CSV has no header row
define('TRUNCATE_TABLE', false);  // Set to true to clear table before import
define('BATCH_SIZE', 100);        // Number of rows to insert per batch

/**
 * Main execution function
 */
function main() {
    echo "=== CSV to MySQL Importer ===\n\n";

    // Validate CSV file exists
    if (!file_exists(CSV_FILE)) {
        die("Error: CSV file '" . CSV_FILE . "' not found.\n");
    }

    // Connect to database
    echo "Connecting to database...\n";
    $conn = connectToDatabase();

    // Read CSV file
    echo "Reading CSV file: " . CSV_FILE . "\n";
    $data = readCSV(CSV_FILE);

    if (empty($data)) {
        die("Error: No data found in CSV file.\n");
    }

    // Extract headers and data
    $headers = HAS_HEADER_ROW ? array_shift($data) : generateHeaders(count($data[0]));
    echo "Found " . count($data) . " rows and " . count($headers) . " columns.\n";
    echo "Columns: " . implode(", ", $headers) . "\n\n";

    // Create table if it doesn't exist
    createTableIfNotExists($conn, DB_TABLE, $headers);

    // Optionally truncate table
    if (TRUNCATE_TABLE) {
        echo "Truncating table...\n";
        truncateTable($conn, DB_TABLE);
    }

    // Import data
    echo "Importing data...\n";
    $imported = importData($conn, DB_TABLE, $headers, $data);

    // Close connection
    mysqli_close($conn);

    echo "\n=== Import Complete ===\n";
    echo "Total rows imported: $imported\n";
}

/**
 * Connect to MySQL database
 */
function connectToDatabase() {
    $conn = @mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if (!$conn) {
        die("Connection failed: " . mysqli_connect_error() . "\n");
    }

    mysqli_set_charset($conn, "utf8mb4");
    echo "Connected successfully.\n\n";

    return $conn;
}

/**
 * Read CSV file and return data as array
 */
function readCSV($filename) {
    $data = [];

    if (($handle = fopen($filename, "r")) !== false) {
        while (($row = fgetcsv($handle, 0, CSV_DELIMITER, CSV_ENCLOSURE, CSV_ESCAPE)) !== false) {
            // Skip empty rows
            if (!empty(array_filter($row))) {
                $data[] = $row;
            }
        }
        fclose($handle);
    } else {
        die("Error: Cannot open CSV file.\n");
    }

    return $data;
}

/**
 * Generate default column headers
 */
function generateHeaders($count) {
    $headers = [];
    for ($i = 1; $i <= $count; $i++) {
        $headers[] = "column_$i";
    }
    return $headers;
}

/**
 * Create table if it doesn't exist
 */
function createTableIfNotExists($conn, $table, $headers) {
    // Sanitize table name
    $table = sanitizeIdentifier($table);

    // Check if table exists
    $result = mysqli_query($conn, "SHOW TABLES LIKE '$table'");

    if (mysqli_num_rows($result) > 0) {
        echo "Table '$table' already exists.\n";
        return;
    }

    echo "Creating table '$table'...\n";

    // Build CREATE TABLE statement
    $columns = [];
    $columns[] = "id INT AUTO_INCREMENT PRIMARY KEY";

    foreach ($headers as $header) {
        $columnName = sanitizeIdentifier($header);
        $columns[] = "`$columnName` TEXT";
    }

    $sql = "CREATE TABLE `$table` (\n    " . implode(",\n    ", $columns) . "\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

    if (!mysqli_query($conn, $sql)) {
        die("Error creating table: " . mysqli_error($conn) . "\n");
    }

    echo "Table created successfully.\n";
}

/**
 * Truncate table
 */
function truncateTable($conn, $table) {
    $table = sanitizeIdentifier($table);
    $sql = "TRUNCATE TABLE `$table`";

    if (!mysqli_query($conn, $sql)) {
        die("Error truncating table: " . mysqli_error($conn) . "\n");
    }
}

/**
 * Import data into database
 */
function importData($conn, $table, $headers, $data) {
    $table = sanitizeIdentifier($table);
    $totalRows = count($data);
    $imported = 0;
    $failed = 0;

    // Sanitize column names
    $columns = array_map('sanitizeIdentifier', $headers);

    // Process in batches
    for ($i = 0; $i < $totalRows; $i += BATCH_SIZE) {
        $batch = array_slice($data, $i, BATCH_SIZE);

        // Build multi-row INSERT statement
        $values = [];
        foreach ($batch as $row) {
            // Ensure row has same number of columns as headers
            $row = array_pad($row, count($columns), '');
            $row = array_slice($row, 0, count($columns));

            // Escape values
            $escapedRow = array_map(function($value) use ($conn) {
                return "'" . mysqli_real_escape_string($conn, $value) . "'";
            }, $row);

            $values[] = "(" . implode(", ", $escapedRow) . ")";
        }

        // Build SQL
        $columnList = implode("`, `", $columns);
        $sql = "INSERT INTO `$table` (`$columnList`) VALUES " . implode(", ", $values);

        // Execute
        if (mysqli_query($conn, $sql)) {
            $imported += count($batch);
        } else {
            $failed += count($batch);
            echo "Error inserting batch starting at row " . ($i + 1) . ": " . mysqli_error($conn) . "\n";
        }

        // Progress indicator
        $progress = min(100, round(($i + BATCH_SIZE) / $totalRows * 100));
        echo "\rProgress: $progress% ($imported/$totalRows rows)";
    }

    echo "\n";

    if ($failed > 0) {
        echo "Warning: $failed rows failed to import.\n";
    }

    return $imported;
}

/**
 * Sanitize database identifiers (table/column names)
 */
function sanitizeIdentifier($name) {
    // Remove backticks and replace non-alphanumeric chars with underscore
    $name = preg_replace('/[^a-zA-Z0-9_]/', '_', $name);
    // Remove leading numbers
    $name = preg_replace('/^[0-9]+/', '', $name);
    // Limit length
    return substr($name, 0, 64);
}

// Run the script
main();
