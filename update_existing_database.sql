-- Run this ONCE in phpMyAdmin (SQL tab, database "garage") if your
-- database already exists, so you don't have to rebuild it.
USE garage;

-- Task 4: refuse duplicate customers (same first name, last name and phone)
ALTER TABLE Customer
    ADD UNIQUE (firstNameCustomer, lastNameCustomer, phone);

-- 11. invoice_totals view (same as in the report, Task 3) - used by list.php and invoice.php
CREATE OR REPLACE VIEW invoice_totals AS
SELECT Invoice.idInvoice,
       COALESCE(LabourTotals.labourTotal, 0) +
       COALESCE(PartTotals.partsTotal, 0) AS subtotal,

       ROUND(
           (COALESCE(LabourTotals.labourTotal, 0) +
            COALESCE(PartTotals.partsTotal, 0))
           * (1 - Invoice.discountPct / 100), 3
       ) AS afterDiscount,

       ROUND(
           (COALESCE(LabourTotals.labourTotal, 0) +
            COALESCE(PartTotals.partsTotal, 0))
           * (1 - Invoice.discountPct / 100)
           * (1 + Invoice.vatRate / 100), 3
       ) AS totalDue

FROM Invoice

LEFT JOIN (
    SELECT idInvoice, SUM(hours * rateCharged) AS labourTotal
    FROM Labour_line
    GROUP BY idInvoice
) AS LabourTotals
ON Invoice.idInvoice = LabourTotals.idInvoice

LEFT JOIN (
    SELECT idInvoice, SUM(quantity * priceCharged) AS partsTotal
    FROM Part_line
    GROUP BY idInvoice
) AS PartTotals
ON Invoice.idInvoice = PartTotals.idInvoice;
