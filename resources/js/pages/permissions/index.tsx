import { useState } from "react";
import { Pencil, Plus, RotateCcw, Save } from "lucide-react";
import { ConfirmDialog } from "@/components/confirm-dialog";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";
import AppMainLayout from "@/layouts/app/app-main-layout";
import { mockPermissions, mockRolePermissions, mockRoles } from "@/data/rbac";
import { PermissionMatrix } from "./components/permission-matrix";
import { ResourceFormDialog, type ResourceFormValues } from "./components/resource-form-dialog";
import { ResourceTable } from "./components/resource-table";
import { RoleFormDialog, type RoleFormValues } from "./components/role-form-dialog";
import { RoleList } from "./components/role-list";
import { getResources, nextId, type PermissionRow, type Role, type RolePermission } from "./components/types";

// role_id -> permission_id yang dicentang
type RolePermissionMap = Record<number, Set<number>>;

const toMap = (rows: RolePermission[], roles: Role[]): RolePermissionMap =>
   Object.fromEntries(
      roles.map((role) => [role.id, new Set(rows.filter((row) => row.role_id === role.id).map((row) => row.permission_id))])
   );

const isSameSet = (a: ReadonlySet<number>, b: ReadonlySet<number>) => a.size === b.size && [...a].every((item) => b.has(item));

// Hapus permission_id tertentu dari semua role (seperti ON DELETE CASCADE di role_permissions)
const withoutPermissions = (map: RolePermissionMap, ids: Set<number>): RolePermissionMap =>
   Object.fromEntries(Object.entries(map).map(([roleId, set]) => [roleId, new Set([...set].filter((id) => !ids.has(id)))]));

export default function Page() {
   // Sementara di state lokal (hilang saat refresh) sampai endpoint roles, permissions & role_permissions tersedia
   const [roles, setRoles] = useState<Role[]>(mockRoles);
   const [permissions, setPermissions] = useState<PermissionRow[]>(mockPermissions);
   const [saved, setSaved] = useState<RolePermissionMap>(() => toMap(mockRolePermissions, mockRoles));
   const [drafts, setDrafts] = useState<RolePermissionMap>(() => toMap(mockRolePermissions, mockRoles));
   const [selectedId, setSelectedId] = useState(mockRoles[0].id);
   const [confirm, setConfirm] = useState<"reset" | "save" | null>(null);

   const role = roles.find((item) => item.id === selectedId)!;
   const isDirty = (roleId: number) => !isSameSet(saved[roleId], drafts[roleId]);
   const dirty = isDirty(selectedId);

   // ===== Role =====

   const updateDraft = (value: Set<number>) => setDrafts((current) => ({ ...current, [selectedId]: value }));
   const resetDraft = () => setDrafts((current) => ({ ...current, [selectedId]: new Set(saved[selectedId]) }));
   const saveDraft = () => setSaved((current) => ({ ...current, [selectedId]: new Set(drafts[selectedId]) }));

   // Role baru dimulai tanpa permission, lalu langsung dipilih agar bisa dicentang
   const createRole = ({ name, description }: RoleFormValues) => {
      const id = nextId(roles);
      setRoles((current) => [...current, { id, name, description }]);
      setSaved((current) => ({ ...current, [id]: new Set() }));
      setDrafts((current) => ({ ...current, [id]: new Set() }));
      setSelectedId(id);
   };

   const updateRole = ({ name, description }: RoleFormValues) =>
      setRoles((current) => current.map((item) => (item.id === selectedId ? { ...item, name, description } : item)));

   // ===== Resource (baris tabel permissions) =====

   const removePermissionIds = (ids: Set<number>) => {
      if (ids.size === 0) return;
      setSaved((current) => withoutPermissions(current, ids));
      setDrafts((current) => withoutPermissions(current, ids));
   };

   const createResource = ({ resource, actions }: ResourceFormValues) =>
      setPermissions((current) => {
         const start = nextId(current);
         return [...current, ...actions.map((action, index) => ({ id: start + index, resource, action }))];
      });

   // Ganti nama resource, tambah action baru, dan hapus action yang dilepas
   const updateResource = (previous: string, { resource, actions }: ResourceFormValues) => {
      const rows = permissions.filter((row) => row.resource === previous);
      const removed = new Set(rows.filter((row) => !actions.includes(row.action)).map((row) => row.id));
      const added = actions.filter((action) => !rows.some((row) => row.action === action));
      const start = nextId(permissions);
      setPermissions([
         ...permissions
            .filter((row) => !removed.has(row.id))
            .map((row) => (row.resource === previous ? { ...row, resource } : row)),
         ...added.map((action, index) => ({ id: start + index, resource, action })),
      ]);
      removePermissionIds(removed);
   };

   const deleteResource = (resource: string) => {
      const removed = new Set(permissions.filter((row) => row.resource === resource).map((row) => row.id));
      setPermissions((current) => current.filter((row) => row.resource !== resource));
      removePermissionIds(removed);
   };

   return (
      <AppMainLayout>
         <Card>
            <CardHeader>
               <CardTitle>Permission</CardTitle>
               <CardDescription>Kelola role, resource beserta action-nya, dan hak akses setiap role</CardDescription>
            </CardHeader>
            <CardContent>
               <Tabs defaultValue="roles" className="gap-4">
                  <TabsList>
                     <TabsTrigger value="roles">Role & Permission</TabsTrigger>
                     <TabsTrigger value="resources">Resource</TabsTrigger>
                  </TabsList>

                  <TabsContent value="roles" className="flex flex-col gap-6">
                     <div className="grid gap-6 md:grid-cols-[16rem_1fr]">
                        <div className="flex flex-col gap-3">
                           <RoleFormDialog
                              roles={roles}
                              title="Tambah Role"
                              description="Buat role baru, lalu atur permission-nya di tabel permission"
                              submitLabel="Tambah"
                              onSubmit={createRole}
                              trigger={
                                 <Button>
                                    <Plus />
                                    Tambah Role
                                 </Button>
                              }
                           />
                           <RoleList roles={roles} selectedId={selectedId} isDirty={isDirty} onSelect={setSelectedId} />
                        </div>
                        <div className="flex min-w-0 flex-col gap-2">
                           <div className="flex items-start justify-between gap-4">
                              <div>
                                 <h2 className="font-medium">{role.name}</h2>
                                 {role.description && <p className="text-sm text-muted-foreground">{role.description}</p>}
                              </div>
                              <RoleFormDialog
                                 role={role}
                                 roles={roles}
                                 title="Edit Role"
                                 description="Ubah nama dan deskripsi role"
                                 submitLabel="Simpan"
                                 onSubmit={updateRole}
                                 trigger={
                                    <Button variant="outline" size="sm">
                                       <Pencil />
                                       Edit
                                    </Button>
                                 }
                              />
                           </div>
                           <PermissionMatrix permissions={permissions} value={drafts[selectedId]} onChange={updateDraft} />
                        </div>
                     </div>
                     <div className="flex items-center justify-between gap-4 border-t pt-4">
                        <div className="flex items-center gap-4">
                           <Button variant="outline" disabled={!dirty} onClick={() => setConfirm("reset")}>
                              <RotateCcw />
                              Reset
                           </Button>
                           {dirty && <p className="text-sm text-muted-foreground">Ada perubahan yang belum disimpan</p>}
                        </div>
                        <Button disabled={!dirty} onClick={() => setConfirm("save")}>
                           <Save />
                           Simpan
                        </Button>
                     </div>
                  </TabsContent>

                  <TabsContent value="resources" className="flex flex-col gap-4">
                     <div className="flex items-center justify-between gap-4">
                        <p className="text-sm text-muted-foreground">
                           Setiap action pada resource menjadi satu permission, contoh <code className="font-mono">driver:create</code>
                        </p>
                        <ResourceFormDialog
                           existingResources={getResources(permissions)}
                           title="Tambah Resource"
                           description="Buat resource (halaman) beserta action yang tersedia"
                           submitLabel="Tambah"
                           onSubmit={createResource}
                           trigger={
                              <Button>
                                 <Plus />
                                 Tambah Resource
                              </Button>
                           }
                        />
                     </div>
                     <ResourceTable permissions={permissions} onUpdate={updateResource} onDelete={deleteResource} />
                  </TabsContent>
               </Tabs>
            </CardContent>
         </Card>

         <ConfirmDialog
            open={confirm === "reset"}
            onOpenChange={(open) => setConfirm(open ? "reset" : null)}
            title="Reset perubahan?"
            description={`Perubahan permission role ${role.name} yang belum disimpan akan dibatalkan.`}
            confirmLabel="Reset"
            destructive
            onConfirm={resetDraft}
         />
         <ConfirmDialog
            open={confirm === "save"}
            onOpenChange={(open) => setConfirm(open ? "save" : null)}
            title="Simpan permission?"
            description={`Permission role ${role.name} akan diperbarui. User dengan role ini akan mengikuti hak akses yang baru.`}
            confirmLabel="Simpan"
            onConfirm={saveDraft}
         />
      </AppMainLayout>
   );
}
