# Business number allocation

`NumberingService` allocates the existing identifier formats for asset tags, device names, component tags, ticket request IDs, and consumable request numbers. `numbering_sequences` has one unique row per target and scope. A transaction locks that row, advances the sequence, and checks the target table before returning a candidate.

The first allocation in a scope reads existing identifiers and starts after the highest suffix. This preserves numbering when deploying to a populated database. Asset and component tags share their respective company/category/year scope across dates; tickets and consumable requests reset daily. The three ticket creation paths use the same target and scope.

Reservation can leave a gap if a later save fails outside the transaction. Gaps are acceptable; identifiers must not be reused. Existing unique indexes remain the final safeguard for stored asset, component, ticket, and consumable request identifiers. `device_name` is not unique in the current schema and is reserved through the shared service only for newly generated values.

BAST PDF numbers are currently derived when a document is downloaded. They need a separate migration that persists document numbers and backfills historical checkout/check-in records before switching to this allocator; generating a fresh number on every download would make the same document change identity.

GA handover numbers are stored on assignments. Existing GA assignments retain their historical `BAST-GA` identifier, while new assignments receive `HANDOVER-GA`. IT handover PDFs already show a Handover/Return title and a sequence-based number, but that sequence is still calculated on download and requires a separate historical backfill before it can be frozen.
