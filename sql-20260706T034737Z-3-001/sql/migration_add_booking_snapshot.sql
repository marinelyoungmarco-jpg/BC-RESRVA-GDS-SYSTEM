-- Persist flight/hotel/car details at confirmation so tickets and "view details" work after catalog rows are removed.
ALTER TABLE BOOKING_ITEM
ADD COLUMN booking_snapshot LONGTEXT NULL
COMMENT 'JSON: flight, hotel, car arrays captured at confirmation'
AFTER remarks;
