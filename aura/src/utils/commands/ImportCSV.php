<?php

namespace ghostphp\aura\utils\commands;

use ghostphp\aura\Path;
use ghostphp\aura\database\DataBaseConnect;
use ghostphp\aura\database\QueryBuilder;
use Exception;
use PDOException;

/**
 * Class ImportCSV
 * Handles importing data from a CSV file into a database table.
 */
class ImportCSV {

    /**
     * @var string Comma-separated list of column names for the table.
     */
    private $table_cols;

    /**
     * @var string The name of the table to import data into.
     */
    private $table_name;

    /**
     * @var string The file path of the CSV file to import.
     */
    private $filePath;

    /**
     * Runs the import process by specifying the table name.
     *
     * @param string $table_name The name of the table to import data into.
     * @return void
     * @throws Exception If the CSV file is not found, not readable, or if reading the header fails.
     * @throws PDOException If there is an error executing the SQL statement.
     */
    public function run($table_name) {
        try {
            // The name is used in a file path and in SQL, so allow only plain identifiers
            if (!\is_string($table_name) || !preg_match('/^[A-Za-z0-9_]+$/', $table_name)) {
                throw new Exception('Invalid table name.');
            }

            $this->table_name = $table_name;
            $this->filePath = Path::storage('csv/' . $this->table_name . '.csv');

            $dbConnect = new DataBaseConnect();
            $pdo = $dbConnect->getPDO();

            if (!file_exists($this->filePath) || !is_readable($this->filePath)) {
                throw new Exception("CSV file not found or not readable: $this->filePath");
            }

            $f = fopen($this->filePath, "r");

            // Read the first row to get column names
            $header = fgetcsv($f, null, ',', '"', '');
            if (!$header) {
                throw new Exception("Failed to read the header from the CSV file.");
            }
            $this->table_cols = implode(', ', $header);

            $line = 1;
            while ($data = fgetcsv($f, null, ',', '"', '')) {
                $line++;
                if (implode('', $data) === '') {
                    continue; // skip blank lines
                }

                if (\count($data) !== \count($header)) {
                    throw new Exception("Line {$line} has " . \count($data) . ' columns; the header has ' . \count($header) . '.');
                }

                // QueryBuilder validates the column names and binds the values as placeholders
                (new QueryBuilder($pdo, $this->table_name))->insert(array_combine($header, $data));
            }
            fclose($f);
        } catch (PDOException $e) {
            print "[ERROR] {$e->getMessage()}\n";
            exit(1);
        } catch (Exception $e) {
            // Also catches InvalidArgumentException from QueryBuilder (invalid column names)
            print "[ERROR] {$e->getMessage()}\n";
            exit(1);
        }
    }
}
