-- Allow grades 0.00–100.00 (DECIMAL(4,2) capped at 99.99).
--
-- MariaDB: drop the CHECK with DROP CONSTRAINT. MySQL 8.0.19+: can use DROP CHECK name.
ALTER TABLE BOOKING_ITEM
    DROP CONSTRAINT chk_booking_has_service;

ALTER TABLE BOOKING_ITEM
    MODIFY COLUMN grade DECIMAL(5, 2) NULL COMMENT 'Grade from 0.00 to 100.00';

-- Optional: restore the rule that at least one of flight/hotel/car is set.
-- This fails while any row has all three NULL (cleanup or DELETE those rows first):
-- ALTER TABLE BOOKING_ITEM
--     ADD CONSTRAINT chk_booking_has_service CHECK (
--         flight_id IS NOT NULL OR hotel_id IS NOT NULL OR car_id IS NOT NULL
--     );
