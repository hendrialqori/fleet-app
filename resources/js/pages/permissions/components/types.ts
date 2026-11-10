import type { PermissionRow } from "@/types/rbac";

export type { PermissionRow, Role, RolePermission } from "@/types/rbac";

// Action bawaan yang selalu ditawarkan di form resource; action lain bisa ditambahkan manual
export const DEFAULT_ACTIONS = ["create", "read", "update", "delete"];

// Urutan action: CRUD dulu, lalu action custom sesuai abjad
export const sortActions = (actions: Iterable<string>) => {
   const unique = [...new Set(actions)];
   const defaults = DEFAULT_ACTIONS.filter((action) => unique.includes(action));
   const custom = unique.filter((action) => !DEFAULT_ACTIONS.includes(action)).sort();
   return [...defaults, ...custom];
};

// Daftar resource unik sesuai urutan kemunculan pertama
export const getResources = (permissions: PermissionRow[]) => [...new Set(permissions.map((row) => row.resource))];

export const nextId = (rows: { id: number }[]) => rows.reduce((max, row) => Math.max(max, row.id), 0) + 1;
