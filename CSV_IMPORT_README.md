# CSV to MySQL Importer

A PHP script to read CSV files and import data into MySQL databases.

## Features

- **Automatic table creation**: Creates the table if it doesn't exist
- **Header detection**: Automatically uses CSV headers as column names
- **Batch processing**: Imports data in configurable batches for better performance
- **Error handling**: Comprehensive error checking and reporting
- **Progress tracking**: Shows real-time import progress
- **Flexible configuration**: Easy to customize for different use cases

## Requirements

- PHP 7.0 or higher
- MySQL 5.6 or higher (or MariaDB)
- MySQLi PHP extension enabled

## Installation

1. Copy `csv_to_mysql.php` to your server
2. Prepare your CSV file
3. Configure the database connection

## Configuration

Edit the configuration constants at the top of `csv_to_mysql.php`:

### Database Configuration

```php
define('DB_HOST', 'localhost');      // MySQL server host
define('DB_USER', 'your_username');  // Database username
define('DB_PASS', 'your_password');  // Database password
define('DB_NAME', 'your_database');  // Database name
define('DB_TABLE', 'imported_data'); // Target table name
```

### CSV File Configuration

```php
define('CSV_FILE', 'data.csv');      // Path to your CSV file
define('CSV_DELIMITER', ',');        // Field delimiter
define('CSV_ENCLOSURE', '"');        // Field enclosure character
define('CSV_ESCAPE', '\\');          // Escape character
```

### Import Options

```php
define('HAS_HEADER_ROW', true);      // Does CSV have header row?
define('TRUNCATE_TABLE', false);     // Clear table before import?
define('BATCH_SIZE', 100);           // Rows per batch insert
```

## Usage

1. **Configure the script** with your database credentials and CSV file path
2. **Run the script** from command line:

```bash
php csv_to_mysql.php
```

Or access it via web browser if running on a web server.

## Example

Using the included `example_data.csv`:

1. Create a MySQL database:
```sql
CREATE DATABASE test_import;
```

2. Update the script configuration:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'password');
define('DB_NAME', 'test_import');
define('DB_TABLE', 'users');
define('CSV_FILE', 'example_data.csv');
```

3. Run the script:
```bash
php csv_to_mysql.php
```

4. Verify the import:
```sql
USE test_import;
SELECT * FROM users;
```

## CSV Format

The script supports standard CSV format:

- **With headers** (recommended):
```csv
name,email,age
John Doe,john@example.com,28
Jane Smith,jane@example.com,34
```

- **Without headers**:
```csv
John Doe,john@example.com,28
Jane Smith,jane@example.com,34
```

Set `HAS_HEADER_ROW` to `false` if your CSV doesn't have headers. The script will generate column names like `column_1`, `column_2`, etc.

## Advanced Features

### Table Creation

If the target table doesn't exist, the script automatically creates it with:
- An auto-incrementing `id` primary key
- TEXT columns for each CSV column
- UTF-8 (utf8mb4) character encoding

### Batch Processing

Large CSV files are processed in batches (default: 100 rows) to:
- Reduce memory usage
- Improve performance
- Prevent timeout issues

Adjust `BATCH_SIZE` based on your server resources and row size.

### Data Sanitization

The script includes:
- SQL injection protection via `mysqli_real_escape_string()`
- Column name sanitization (removes special characters)
- Empty row filtering

## Troubleshooting

### "CSV file not found"
- Verify the CSV_FILE path is correct
- Use absolute path if needed: `/full/path/to/file.csv`

### "Connection failed"
- Check database credentials
- Verify MySQL server is running
- Ensure user has proper permissions

### "Error creating table"
- Verify user has CREATE TABLE permission
- Check table name doesn't contain invalid characters

### Import fails or is slow
- Try reducing BATCH_SIZE
- Check MySQL max_allowed_packet setting
- Verify sufficient disk space

## Security Notes

- **Never expose database credentials** in publicly accessible files
- Use **environment variables** for production deployments
- Restrict **file permissions** on the script (chmod 600)
- Consider using **PDO with prepared statements** for additional security
- **Validate and sanitize** CSV data before import if coming from untrusted sources

## License

Free to use and modify for any purpose.
