-- Compatibility rollback only on an isolated restore, after stopping the new app.
-- Keep widened columns, reserved identity sequence and activation flags to avoid losing account data.
-- Authentication attempts are transient. Preserve them for inspection.
RENAME TABLE ce_rate_limits TO ce_rate_limits_retired_20261228;
