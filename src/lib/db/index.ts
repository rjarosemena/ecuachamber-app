import "server-only";
import Database from "better-sqlite3";
import { drizzle } from "drizzle-orm/better-sqlite3";
import { migrate } from "drizzle-orm/better-sqlite3/migrator";
import fs from "node:fs";
import path from "node:path";
import * as schema from "./schema";

/**
 * Database client.
 *
 * Development uses a local SQLite file (DATABASE_PATH, default ./data/ecuachamber.db).
 * For production, point Drizzle at a hosted database (e.g. Turso/libSQL keeps this
 * exact schema; Postgres needs the schema ported to drizzle-orm/pg-core). All app
 * code awaits queries, so the driver can be swapped here without touching callers.
 */
const dbPath = process.env.DATABASE_PATH ?? path.join(process.cwd(), "data", "ecuachamber.db");

function create() {
  fs.mkdirSync(path.dirname(dbPath), { recursive: true });
  const sqlite = new Database(dbPath);
  sqlite.pragma("journal_mode = WAL");
  sqlite.pragma("foreign_keys = ON");
  const db = drizzle(sqlite, { schema });
  migrate(db, { migrationsFolder: path.join(process.cwd(), "drizzle") });
  return db;
}

const g = globalThis as unknown as { __db?: ReturnType<typeof create> };
export const db = g.__db ?? (g.__db = create());
export { schema };
