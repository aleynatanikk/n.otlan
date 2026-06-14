-- Bildirimlerde "note" kelimesini "Not" ile değiştir
UPDATE notifications 
SET title = REPLACE(title, 'note beğenildi', 'Not beğenildi')
WHERE title LIKE '%note%';

-- Ayrıca "note" kelimesini tek başına "Not" ile değiştir (diğer durumlar için)
UPDATE notifications 
SET title = REPLACE(title, 'note', 'Not')
WHERE title LIKE '%note%' AND title NOT LIKE '%Not%';

