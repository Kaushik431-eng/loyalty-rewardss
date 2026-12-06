<?php
// MySQL schema.sql ko SQLite ke liye badalta hai, taaki test bina MySQL ke chale.
function sqlite_schema(): string
{
    $sql = file_get_contents(__DIR__ . '/../database/schema.sql');
    $sql = preg_replace('/^(CREATE DATABASE|USE ).*$/m', '', $sql);
    $sql = preg_replace('/,\s*INDEX \([^)]*\)/', '', $sql);
    $sql = str_replace('INT AUTO_INCREMENT PRIMARY KEY', 'INTEGER PRIMARY KEY AUTOINCREMENT', $sql);
    $sql = preg_replace('/ENUM\([^)]*\)/', 'TEXT', $sql);
    return str_replace(' ENGINE=InnoDB', '', $sql);
}
