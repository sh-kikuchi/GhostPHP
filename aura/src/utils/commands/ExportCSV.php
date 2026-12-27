<?php

namespace ghostphp\aura\utils\commands;

use ghostphp\aura\Path;
use ghostphp\aura\database\DataBaseConnect;
use ghostphp\aura\database\QueryBuilder;
use PDOException;

/**
 * Class ExportCSV
 * Handles exporting data from a database table to a CSV file.
 */
class ExportCSV {

    /**
     * @var string The name of the table to export.
     */
    private $tableName;

    /**
     * @var string The file path where the CSV will be saved.
     */
    private $filePath;

    /**
     * Runs the export process by specifying the table name.
     *
     * @param string $tableName The name of the table to export.
     * @return void
     */
    function run($tableName) {
        // The name is used in a file path and in SQL, so allow only plain identifiers
        if (!\is_string($tableName) || !preg_match('/^[A-Za-z0-9_]+$/', $tableName)) {
            print "[ERROR] Invalid table name.\n";
            exit(1);
        }

        $this->tableName = $tableName;
        $this->filePath = Path::storage('csv/' . $this->tableName . '.csv');

        try {
            $dbConnect = new DataBaseConnect();
            $pdo = $dbConnect->getPDO();

            // QueryBuilder quotes the validated table name
            $rows = (new QueryBuilder($pdo, $this->tableName))->get();

            $fp = fopen($this->filePath, 'w');
            foreach ($rows as $row) {
                $this->writeRowToCsv($fp, $row);
            }
            fclose($fp);  // Close the file after writing

        } catch (PDOException $e) {
            $this->handleError($e);
        }
    }

    /**
     * Writes a row of data to the CSV file.
     *
     * fputcsv() quotes every field that needs it and doubles embedded quotes,
     * so a value containing '"' or ',' no longer breaks the file.
     *
     * @param resource $fp The file pointer resource.
     * @param array $row The row data to write.
     * @return void
     */
    private function writeRowToCsv($fp, $row) {
        fputcsv($fp, array_values($row), ',', '"', '');
    }

    /**
     * Handles errors by printing the error message.
     *
     * @param PDOException $e The PDOException instance containing the error message.
     * @return void
     */
    private function handleError($e) {
        print "[ERROR] {$e->getMessage()}\n";
        exit(1);
    }
}
