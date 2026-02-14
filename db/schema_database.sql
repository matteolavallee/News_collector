CREATE DATABASE IF NOT EXISTS newsdb;

USE newsdb;

CREATE TABLE IF NOT EXISTS articles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    source VARCHAR(255),
    author VARCHAR(100),
    title VARCHAR(255),
    description TEXT,
    url TEXT,
    url_to_image TEXT,
    published_at DATETIME,
    category VARCHAR(50) DEFAULT 'Empty',
    summary TEXT,
    langage VARCHAR(10) DEFAULT 'en',
    is_recent ENUM('pending', 'recent', 'old', 'unknown', 'paywall') DEFAULT 'pending',
    pertinency DECIMAL(3,2) DEFAULT -1.0,
    
    FULLTEXT ft_articles (title, description, summary, source)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS summaries_by_day (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255),
    date DATETIME,
    content TEXT,
    key_words VARCHAR(255),
    podcast TEXT,
    path_to_podcast VARCHAR(255),
    sources VARCHAR(500),
    langage VARCHAR(10) DEFAULT 'fr'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- DROP TABLE articles;
-- DROP TABLE summaries_by_day;