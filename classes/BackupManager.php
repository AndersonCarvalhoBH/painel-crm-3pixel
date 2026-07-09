<?php

class BackupManager
{
    private $pdo;
    private $baseDir;
    private $backupDir;
    private $retentionDays;
    private $lastStats = [
        'files_added' => 0,
        'bytes_added' => 0,
        'skipped' => 0,
        'errors' => 0,
    ];

    public function __construct(PDO $pdo, $baseDir = null, $backupDir = null, $retentionDays = 15)
    {
        $this->pdo = $pdo;
        $this->baseDir = $baseDir ? rtrim($baseDir, DIRECTORY_SEPARATOR) : dirname(__DIR__);
        $this->backupDir = $backupDir ? rtrim($backupDir, DIRECTORY_SEPARATOR) : $this->baseDir . DIRECTORY_SEPARATOR . 'backups';
        $this->retentionDays = (int)$retentionDays;
    }

    public function getBackupDir()
    {
        return $this->backupDir;
    }

    public function ensureBackupDir()
    {
        if (!is_dir($this->backupDir)) {
            mkdir($this->backupDir, 0755, true);
        }
    }


    public function getLastStats()
    {
        return $this->lastStats;
    }

    public function listBackups()
    {
        $this->ensureBackupDir();
        $files = glob($this->backupDir . DIRECTORY_SEPARATOR . 'backup_*.zip');
        if (!$files) {
            return [];
        }
        rsort($files);
        $list = [];
        foreach ($files as $file) {
            $entry = [
                'name' => basename($file),
                'size' => filesize($file),
                'created_at' => filemtime($file),
            ];
            $manifest = $this->readManifest($file);
            if ($manifest) {
                $entry['meta'] = $manifest;
            }
            $list[] = $entry;
        }
        return $list;
    }

    public function cleanupOldBackups()
    {
        // Keep only the 2 most recent backups to preserve disk space
        $files = glob($this->backupDir . DIRECTORY_SEPARATOR . 'backup_*.zip') ?: [];
        if (count($files) <= 2) {
            return;
        }
        // Sort oldest first
        usort($files, fn($a, $b) => filemtime($a) - filemtime($b));
        // Delete all except the 2 most recent
        $toDelete = array_slice($files, 0, count($files) - 2);
        foreach ($toDelete as $file) {
            @unlink($file);
        }
    }

    public function createBackup()
    {
        $this->ensureBackupDir();

        $timestamp = date('Ymd_His');
        $sqlFile = $this->backupDir . DIRECTORY_SEPARATOR . 'db_' . $timestamp . '.sql';
        $zipFile = $this->backupDir . DIRECTORY_SEPARATOR . 'backup_' . $timestamp . '.zip';

        $this->dumpDatabase($sqlFile);
        $this->createZip($zipFile, $sqlFile);
        $this->lastStats['zip_size'] = file_exists($zipFile) ? filesize($zipFile) : 0;

        if (file_exists($sqlFile)) {
            @unlink($sqlFile);
        }

        $this->cleanupOldBackups();

        return $zipFile;
    }

    public function restoreBackup($zipFileName)
    {
        $this->ensureBackupDir();

        $zipPath = realpath($this->backupDir . DIRECTORY_SEPARATOR . $zipFileName);
        if (!$zipPath || strpos($zipPath, realpath($this->backupDir)) !== 0) {
            throw new Exception('Backup invalido');
        }

        $tmpDir = $this->backupDir . DIRECTORY_SEPARATOR . 'tmp_restore_' . date('Ymd_His');
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new Exception('Nao foi possivel abrir o backup');
        }
        $zip->extractTo($tmpDir);
        $zip->close();

        $dbFile = $tmpDir . DIRECTORY_SEPARATOR . 'db.sql';
        if (!file_exists($dbFile)) {
            $dbFile = $this->findFile($tmpDir, 'db.sql');
        }

        if (!$dbFile || !file_exists($dbFile)) {
            $this->deleteDir($tmpDir);
            throw new Exception('Arquivo db.sql nao encontrado no backup');
        }

        $this->restoreDatabase($dbFile);
        $this->restoreFiles($tmpDir);

        $this->deleteDir($tmpDir);
        return true;
    }


    private function resetStats()
    {
        $this->lastStats = [
            'files_added' => 0,
            'bytes_added' => 0,
            'skipped' => 0,
            'errors' => 0,
        ];
    }

    private function dumpDatabase($outputFile)
    {
        $tables = $this->pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        $fh = fopen($outputFile, 'w');
        if (!$fh) {
            throw new Exception('Nao foi possivel criar o arquivo SQL');
        }

        fwrite($fh, "-- Backup gerado em " . date('c') . "\n\n");

        foreach ($tables as $table) {
            $createRow = $this->pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_ASSOC);
            $createSql = $createRow['Create Table'] ?? '';
            if ($createSql) {
                fwrite($fh, "DROP TABLE IF EXISTS `{$table}`;\n");
                fwrite($fh, $createSql . ";\n\n");
            }

            $stmt = $this->pdo->query("SELECT * FROM `{$table}`", PDO::FETCH_ASSOC);
            $rows = [];
            $rowCount = 0;
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $rows[] = $row;
                $rowCount++;
                if ($rowCount % 500 === 0) {
                    $this->writeInsertBatch($fh, $table, $rows);
                    $rows = [];
                }
            }
            if (!empty($rows)) {
                $this->writeInsertBatch($fh, $table, $rows);
            }
            fwrite($fh, "\n");
        }

        fclose($fh);
    }

    private function writeInsertBatch($fh, $table, array $rows)
    {
        if (empty($rows)) {
            return;
        }
        $columns = array_keys($rows[0]);
        $colList = '`' . implode('`,`', $columns) . '`';
        $values = [];

        foreach ($rows as $row) {
            $escaped = [];
            foreach ($columns as $col) {
                $value = $row[$col];
                if ($value === null) {
                    $escaped[] = 'NULL';
                } else {
                    $escaped[] = $this->pdo->quote($value);
                }
            }
            $values[] = '(' . implode(',', $escaped) . ')';
        }

        fwrite($fh, "INSERT INTO `{$table}` ({$colList}) VALUES\n" . implode(",\n", $values) . ";\n");
    }

    private function createZip($zipFile, $sqlFile)
    {
        $this->resetStats();
        $zip = new ZipArchive();
        if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new Exception('Nao foi possivel criar o arquivo ZIP');
        }

        if ($zip->addFile($sqlFile, 'db.sql')) {
            $this->lastStats['files_added']++;
            $this->lastStats['bytes_added'] += file_exists($sqlFile) ? filesize($sqlFile) : 0;
        } else {
            $this->lastStats['errors']++;
        }

        $baseDirReal = realpath($this->baseDir);
        $backupDirReal = realpath($this->backupDir);

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->baseDir, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            $filePath = $file->getPathname();
            $fileReal = realpath($filePath);

            if (!$fileReal || !is_readable($fileReal)) {
                $this->lastStats['skipped']++;
                continue;
            }
            
            // Skip Backup Directory itself
            if ($backupDirReal && strpos($fileReal, $backupDirReal) === 0) {
                continue;
            }

            // FILTER: Skip heavy/dev directories and specific files
            if (
                strpos($fileReal, DIRECTORY_SEPARATOR . 'node_modules' . DIRECTORY_SEPARATOR) !== false ||
                strpos($fileReal, DIRECTORY_SEPARATOR . '.git' . DIRECTORY_SEPARATOR) !== false ||
                strpos($fileReal, DIRECTORY_SEPARATOR . '.vscode' . DIRECTORY_SEPARATOR) !== false ||
                strpos($fileReal, DIRECTORY_SEPARATOR . '.idea' . DIRECTORY_SEPARATOR) !== false ||
                basename($fileReal) === 'error_log'
            ) {
                $this->lastStats['skipped']++;
                continue;
            }

            $relativePath = ltrim(str_replace($baseDirReal, '', $fileReal), DIRECTORY_SEPARATOR);
            if ($relativePath === '') {
                continue;
            }
            $added = $zip->addFile($fileReal, $relativePath);
            if ($added) {
                $this->lastStats['files_added']++;
                $this->lastStats['bytes_added'] += filesize($fileReal);
            } else {
                $this->lastStats['errors']++;
            }
        }

        $manifest = [
            'created_at' => date('c'),
            'files_added' => $this->lastStats['files_added'],
            'bytes_added' => $this->lastStats['bytes_added'],
            'skipped' => $this->lastStats['skipped'],
            'errors' => $this->lastStats['errors'],
        ];
        $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $zip->close();
    }

    private function restoreDatabase($sqlFile)
    {
        $sql = file_get_contents($sqlFile);
        if ($sql === false) {
            throw new Exception('Nao foi possivel ler o arquivo SQL');
        }

        $statements = $this->splitSqlStatements($sql);
        foreach ($statements as $statement) {
            $trimmed = trim($statement);
            if ($trimmed === '') {
                continue;
            }
            $this->pdo->exec($trimmed);
        }
    }

    private function restoreFiles($tmpDir)
    {
        $baseDirReal = realpath($this->baseDir);
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($tmpDir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            $srcPath = $item->getPathname();
            $relativePath = ltrim(str_replace($tmpDir, '', $srcPath), DIRECTORY_SEPARATOR);
            if ($relativePath === '' || $relativePath === 'db.sql') {
                continue;
            }

            $destPath = $baseDirReal . DIRECTORY_SEPARATOR . $relativePath;

            if ($item->isDir()) {
                if (!is_dir($destPath)) {
                    mkdir($destPath, 0755, true);
                }
                continue;
            }

            $destDir = dirname($destPath);
            if (!is_dir($destDir)) {
                mkdir($destDir, 0755, true);
            }

            copy($srcPath, $destPath);
        }
    }

    private function splitSqlStatements($sql)
    {
        $statements = [];
        $buffer = '';
        $inString = false;
        $stringChar = '';
        $len = strlen($sql);

        for ($i = 0; $i < $len; $i++) {
            $char = $sql[$i];
            $next = $i + 1 < $len ? $sql[$i + 1] : '';

            if (!$inString && ($char === '-' && $next === '-')) {
                while ($i < $len && $sql[$i] !== "\n") {
                    $i++;
                }
                continue;
            }

            if (!$inString && $char === '#') {
                while ($i < $len && $sql[$i] !== "\n") {
                    $i++;
                }
                continue;
            }

            if (!$inString && $char === '/' && $next === '*') {
                $i += 2;
                while ($i < $len && !($sql[$i] === '*' && ($i + 1 < $len && $sql[$i + 1] === '/'))) {
                    $i++;
                }
                $i++;
                continue;
            }

            if ($char === '\'' || $char === '"') {
                if ($inString && $char === $stringChar) {
                    $inString = false;
                } elseif (!$inString) {
                    $inString = true;
                    $stringChar = $char;
                }
            }

            if ($char === ';' && !$inString) {
                $statements[] = $buffer;
                $buffer = '';
                continue;
            }

            $buffer .= $char;
        }

        if (trim($buffer) !== '') {
            $statements[] = $buffer;
        }

        return $statements;
    }


    private function readManifest($zipFile)
    {
        if (!class_exists('ZipArchive')) {
            return null;
        }
        $zip = new ZipArchive();
        if ($zip->open($zipFile) !== true) {
            return null;
        }
        $content = null;
        $index = $zip->locateName('manifest.json', ZipArchive::FL_NODIR);
        if ($index !== false) {
            $content = $zip->getFromIndex($index);
        }
        $zip->close();
        if (!$content) {
            return null;
        }
        $data = json_decode($content, true);
        return is_array($data) ? $data : null;
    }

    private function deleteDir($dir)
    {
        if (!is_dir($dir)) {
            return;
        }
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            if ($item->isDir()) {
                @rmdir($item->getPathname());
            } else {
                @unlink($item->getPathname());
            }
        }
        @rmdir($dir);
    }

    private function findFile($dir, $fileName)
    {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS)
        );
        foreach ($iterator as $item) {
            if ($item->isFile() && $item->getFilename() === $fileName) {
                return $item->getPathname();
            }
        }
        return null;
    }
}

?>
