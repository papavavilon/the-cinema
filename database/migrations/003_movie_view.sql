CREATE OR REPLACE SQL SECURITY INVOKER VIEW `moviedetails` AS
SELECT m.*, g.Name AS GenreName, v.Format AS VersionFormat,
  media.ImageFileName, media.GalleryImages
FROM Movie m
LEFT JOIN Genre g ON g.Genre_ID=m.Genre_ID
LEFT JOIN Version v ON v.Version_ID=m.Version_ID
LEFT JOIN (
  SELECT Movie_ID,
    MAX(CASE WHEN IsFeatured=1 THEN FileName END) AS ImageFileName,
    GROUP_CONCAT(CASE WHEN IsFeatured=0 THEN FileName END ORDER BY Media_ID) AS GalleryImages
  FROM Media GROUP BY Movie_ID
) media ON media.Movie_ID=m.Movie_ID;
