import type { NextConfig } from "next";

// Data in this app is per-request (sessions, members, payments), so we use
// classic dynamic rendering instead of Cache Components for now.
const nextConfig: NextConfig = {
  serverExternalPackages: ["better-sqlite3"],
  turbopack: {
    rules: {
      "*.css": {
        loaders: ["@tailwindcss/turbopack"],
        as: "*.css",
      },
    },
  },
};

export default nextConfig;
