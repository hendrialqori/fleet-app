import { useMemo, useState } from "react";
import { router } from "@inertiajs/react";
import { Pencil, Plus, RotateCcw, Save } from "lucide-react";
import { ConfirmDialog } from "@/components/confirm-dialog";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";
import AppMainLayout from "@/layouts/app/app-main-layout";
import type { PermissionRow, Role, RolePermission, SubmitHelpers } from "@/types/rbac";
import { PermissionMatrix } from "./components/permission-matrix";
import { ResourceFormDialog, type ResourceFormValues } from "./components/resource-form-dialog";
import { ResourceTable } from "./components/resource-table";
import { RoleFormDialog, type RoleFormValues } from "./components/role-form-dialog";
import { RoleList } from "./components/role-list";
import { getResources } from "./components/types";

type PageProps = {
   roles: Role[];
   permissions: PermissionRow[];
   rolePermissions: RolePermission[];
};

const EMPTY = new Set<number>();

const isSameSet = (a: ReadonlySet<number>, b: ReadonlySet<number>) => a.size === b.size && [...a].every((item) => b.has(item));

// preserveState menjaga role terpilih & centang yang belum disimpan setelah request selesai
const visitOptions = { preserveScroll: true, preserveState: true };

const submitOptions = ({ close, setErrors }: SubmitHelpers) => ({ ...visitOptions, onSuccess: close, onError: setErrors });

export default function Page({ roles, permissions, rolePermissions }: PageProps) {
   // Centang yang belum disimpan per role; role tanpa draft memakai data dari server
   const [drafts, setDrafts] = useState<Record<number, Set<number>>>({});
   const [selectedId, setSelectedId] = useState<number | null>(roles[0]?.id ?? null);
   const [confirm, setConfirm] = useState<"reset" | "save" | null>(null);

   const saved = useMemo(() => {
      const map: Record<number, Set<number>> = {};
      rolePermissions.forEach(({ role_id, permission_id }) => (map[role_id] ??= new Set()).add(permission_id));
      return map;
   }, [rolePermissions]);

   const permissionIds = useMemo(() => new Set(permissions.map((row) => row.id)), [permissions]);

   const role = roles.find((item) => item.id === selectedId) ?? roles[0] ?? null;
   const savedOf = (roleId: number) => saved[roleId] ?? EMPTY;
   // Draft dibersihkan dari permission yang sudah dihapus lewat tab Resource
   const draftOf = (roleId: number) => {
      const draft = drafts[roleId];
      return draft ? new Set([...draft].filter((id) => permissionIds.has(id))) : savedOf(roleId);
   };
   const isDirty = (roleId: number) => !isSameSet(draftOf(roleId), savedOf(roleId));
   const dirty = role ? isDirty(role.id) : false;

   const clearDraft = (roleId: number) =>
      setDrafts((current) => {
         const next = { ...current };
         delete next[roleId];
         return next;
      });

   // ===== Role =====

   const updateDraft = (value: Set<number>) => role && setDrafts((current) => ({ ...current, [role.id]: value }));

   const saveDraft = () => {
      if (!role) return;
      router.put(
         route("roles.permissions.update", role.id),
         { permission_ids: [...draftOf(role.id)] },
         { ...visitOptions, onSuccess: () => clearDraft(role.id) }
      );
   };

   // Role baru langsung dipilih setelah tersimpan agar permission-nya bisa dicentang
   const createRole = (values: RoleFormValues, { close, setErrors }: SubmitHelpers) =>
      router.post(route("roles.store"), values, {
         ...visitOptions,
         onSuccess: (page) => {
            close();
            const created = (page.props.roles as Role[]).find((item) => item.name === values.name);
            if (created) setSelectedId(created.id);
         },
         onError: setErrors,
      });

   const updateRole = (values: RoleFormValues, helpers: SubmitHelpers) =>
      role && router.put(route("roles.update", role.id), values, submitOptions(helpers));

   // ===== Resource (baris tabel permissions) =====

   const createResource = (values: ResourceFormValues, helpers: SubmitHelpers) =>
      router.post(route("permission-resources.store"), values, submitOptions(helpers));

   const updateResource = (previous: string, values: ResourceFormValues, helpers: SubmitHelpers) =>
      router.put(route("permission-resources.update", previous), values, submitOptions(helpers));

   const deleteResource = (resource: string) => router.delete(route("permission-resources.destroy", resource), visitOptions);

   const createRoleDialog = (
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
   );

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
                     {role ? (
                        <>
                           <div className="grid gap-6 md:grid-cols-[16rem_1fr]">
                              <div className="flex flex-col gap-3">
                                 {createRoleDialog}
                                 <RoleList roles={roles} selectedId={role.id} isDirty={isDirty} onSelect={setSelectedId} />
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
                                 <PermissionMatrix permissions={permissions} value={draftOf(role.id)} onChange={updateDraft} />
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
                        </>
                     ) : (
                        <div className="flex flex-col items-center gap-3 rounded-md border py-10 text-sm text-muted-foreground">
                           Belum ada role.
                           {createRoleDialog}
                        </div>
                     )}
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

         {role && (
            <>
               <ConfirmDialog
                  open={confirm === "reset"}
                  onOpenChange={(open) => setConfirm(open ? "reset" : null)}
                  title="Reset perubahan?"
                  description={`Perubahan permission role ${role.name} yang belum disimpan akan dibatalkan.`}
                  confirmLabel="Reset"
                  destructive
                  onConfirm={() => clearDraft(role.id)}
               />
               <ConfirmDialog
                  open={confirm === "save"}
                  onOpenChange={(open) => setConfirm(open ? "save" : null)}
                  title="Simpan permission?"
                  description={`Permission role ${role.name} akan diperbarui. User dengan role ini akan mengikuti hak akses yang baru.`}
                  confirmLabel="Simpan"
                  onConfirm={saveDraft}
               />
            </>
         )}
      </AppMainLayout>
   );
}
