# Business number allocation

`NumberingService` allocates the existing identifier formats for asset tags, device names, component tags, ticket request IDs, and consumable request numbers. `numbering_sequences` has one unique row per target and scope. A transaction locks that row, advances the sequence, and checks the target table before returning a candidate.

The first allocation in a scope reads existing identifiers and starts after the highest suffix. This preserves numbering when deploying to a populated database. Asset and component tags share their respective company/category/year scope across dates; tickets and consumable requests reset daily. The three ticket creation paths use the same target and scope.

Reservation can leave a gap if a later save fails outside the transaction. Gaps are acceptable; identifiers must not be reused. Existing unique indexes remain the final safeguard for stored asset, component, ticket, and consumable request identifiers. `device_name` is not unique in the current schema and is reserved through the shared service only for newly generated values.

GA handover numbers are stored on assignments. Existing GA assignments retain their historical `BAST-GA` identifier, while new assignments receive `HANDOVER-GA`.

Customer placements keep one reference in the format `HANDOVER-CUST/YYYY/NNNN`. The two documents append `-REQ` for the requester and `-LOG` for logistics. Each stores its own selected participants and signed copy. Issuing the pair on an active legacy placement preserves the original unsuffixed document and its signed copy. Returns retain their separate `RETURN-CUST/YYYY/NNNN` sequence.

IT handover and return numbers are stored on `asset_checkouts`. The migration freezes existing PDF numbers using each record's current year, ID order, and current company code. New checkouts receive `HANDOVER-IT/YYYY/NNN`; a return receives `RETURN-IT/YYYY/NNN` when `checked_in_at` is set. PDF downloads read those stored values. An incomplete historical checkout with no checkout date gets a distinct `No.LEGACY-ID` number so the unique index can be applied without inventing a dated sequence.
