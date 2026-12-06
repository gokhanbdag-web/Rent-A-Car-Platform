-- Clearly labeled sample ratings for every published villa.
-- Demo reviews have no booking row, cannot be mistaken for verified stays,
-- and are excluded from each customer's private "My Reviews" page.
ALTER TABLE reviews
  MODIFY booking_id BIGINT UNSIGNED NULL,
  ADD COLUMN is_demo TINYINT(1) NOT NULL DEFAULT 0 AFTER status;
-- Demo reviewers and reviews are not installed in the rental platform.
