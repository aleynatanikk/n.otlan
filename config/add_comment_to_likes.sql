-- likes tablosuna 'comment' tipini ekle
ALTER TABLE likes MODIFY COLUMN item_type ENUM('note', 'pdf', 'exam', 'forum_post', 'project', 'comment') NOT NULL;

