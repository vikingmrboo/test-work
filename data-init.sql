CREATE TABLE user (
    id bigint AUTO_INCREMENT primary key,
    first_name VARCHAR(255) not null,
    last_name VARCHAR(255) not null,
    birthdate DATE not null,
    INDEX idx_user_birthdate (birthdate),
    UNIQUE INDEX uniq_user_uniq (first_name, last_name, birthdate)
);
INSERT INTO user (first_name, last_name, birthdate) VALUES
    ('Ivan', 'Ivanov', '2005-01-01'),
    ('Marina', 'Ivanova', '2011-03-01');

CREATE TABLE book (
    id bigint AUTO_INCREMENT primary key,
    name VARCHAR(255) not null,
    author VARCHAR(255) not null,
    INDEX idx_book_author (author)
);
INSERT INTO book (name, author) VALUES
    ('Romeo and Juliet', 'William Shakespeare'),
    ('War and Peace', 'Leo Tolstoy'),
    ('Hamlet', 'William Shakespeare'),
    ('Otello', 'William Shakespeare');

CREATE TABLE user_book (
    user_id bigint not null,
    book_id bigint not null,
    get_date DATETIME not null,
    return_date DATETIME not null,
    PRIMARY KEY (user_id, book_id),
    INDEX idx_user_book_dates (get_date, return_date)
);
INSERT INTO user_book (user_id, book_id, get_date, return_date) VALUES
    (1, 2, '2022-01-01', '2022-02-01'),
    (2, 1, '2021-01-01', '2022-01-01'),
    (2, 3, '2022-01-01', '2022-01-10'),
    (2, 4, '2022-02-01', '2022-02-05');

