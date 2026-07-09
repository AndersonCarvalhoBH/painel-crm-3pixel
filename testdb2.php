<?php require 'config/database.php'; \ = Database::getInstance()->getConnection(); \ = \->query('SHOW TABLES'); print_r(\->fetchAll(PDO::FETCH_COLUMN)); ?>
