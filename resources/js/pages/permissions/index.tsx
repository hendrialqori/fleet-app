import { useMemo, useState } from "react";
import { Plus, RotateCcw, Save } from "lucide-react";
import { Button } from "@/components/ui/button";
import { PageHeader } from "@/components/page-header";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";
import { useDialogState } from "@/hooks/use-dialog-state";
import { usePermission } from "@/hooks/use-permission";
import { Guard } from "@/components/guard";
import AppMainLayout from "@/layouts/app/app-main-layout";
import type { PermissionRow, Role, RolePermission } from "@/types/rbac";
import { CreateResourceDialog } from "./components/create-resource-dialog";
import { CreateRoleDialog } from "./components/create-role-dialog";
import { DeleteResourceDialog } from "./components/delete-resource-dialog";
import { EditResourceDialog } from "./components/edit-resource-dialog";
import { EditRoleDialog } from "./components/edit-role-dialog";
import { PermissionMatrix } from "./components/permission-matrix";
import { ResetRolePermissionsDialog } from "./components/reset-role-permissions-dialog";
import { ResourceTable } from "./components/resource-table";
import { RoleList } from "./components/role-list";
import { SaveRolePermissionsDialog } from "./components/save-role-permissions-dialog";
import type { ResourceFormValues } from "./schema/resource";

type PageProps = {
   roles: Role[];
   permissions: PermissionRow[];
   rolePermissions: RolePermission[];
};

const EMPTY = new Set<number>();

// Tab bergaris bawah, sama dengan FilterTabs di halaman daftar
const TAB_TRIGGER_CLASS =
   "text-muted-foreground hover:text-foreground data-[state=active]:border-primary data-[state=active]:text-foreground h-auto flex-none rounded-none border-0 border-b-2 border-transparent px-0.5 pt-1 pb-3 font-normal data-[state=active]:bg-transparent data-[state=active]:shadow-none";

const isSameSet = (a: ReadonlySet<number>, b: ReadonlySet<number>) => a.size === b.size && [...a].every((item) => b.has(item));

export default function Page({ roles, permissions, rolePermissions }: PageProps) {
   // Aksi tanpa permission disembunyikan (guard mengembalikan undefined); server tetap menolaknya lewat middleware route
   const { can, guard } = usePermission();

   // Centang yang belum disimpan per role; role tanpa draft memakai data dari server
   const [drafts, setDrafts] = useState<Record<number, Set<number>>>({});
   const [selectedId, setSelectedId] = useState<number | null>(roles[0]?.id ?? null);

   // Satu state per aksi agar mudah ditelusuri
   const createRoleDialog = useDialogState<null>();
   const editRoleDialog = useDialogState<Role>();
   const saveDialog = useDialogState<Role>();
   const resetDialog = useDialogState<Role>();
   const createResourceDialog = useDialogState<null>();
   const editResourceDialog = useDialogState<ResourceFormValues>();
   const deleteResourceDialog = useDialogState<string>();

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
   // Centang role terpilih dihitung sekali per render (dipakai jumlah, matrix, dan status belum disimpan)
   const selectedDraft = role ? draftOf(role.id) : EMPTY;
   const dirty = role ? !isSameSet(selectedDraft, savedOf(role.id)) : false;

   const updateDraft = (value: Set<number>) => role && setDrafts((current) => ({ ...current, [role.id]: value }));

   const clearDraft = (roleId: number) =>
      setDrafts((current) => {
         const next = { ...current };
         delete next[roleId];
         return next;
      });

   const createRoleButton = (
      <Guard allow="permissions:create">
         <Button onClick={() => createRoleDialog.open(null)}>
            <Plus />
            Tambah Role
         </Button>
      </Guard>
   );

   return (
      <AppMainLayout>
         {/* Tata letak sama dengan halaman daftar: latar abu, header halaman, lalu kartu putih */}
         <div className="-mx-5 flex-1 bg-[#F7F7F8] px-5 py-6 sm:px-8">
            <div className="flex flex-col gap-6">
               <PageHeader
                  breadcrumb={["Hak Akses", "Peran & Izin"]}
                  title="Peran & Izin"
                  description="Kelola role, resource beserta action-nya, dan hak akses setiap role"
               />

               <section aria-label="Pengaturan permission" className="overflow-hidden rounded-2xl border border-[#ECECEF] bg-white">
               <Tabs defaultValue="roles" className="gap-0">
                  <div className="border-b border-[#ECECEF] px-5 pt-3">
                     <TabsList aria-label="Bagian halaman permission" className="h-auto gap-6 rounded-none bg-transparent p-0">
                        {[
                           { value: "roles", label: "Role & Permission" },
                           { value: "resources", label: "Resource" },
                        ].map((tab) => (
                           <TabsTrigger key={tab.value} value={tab.value} className={TAB_TRIGGER_CLASS}>
                              {tab.label}
                           </TabsTrigger>
                        ))}
                     </TabsList>
                  </div>

                  <TabsContent value="roles" className="flex flex-col gap-6 p-5">
                     {role ? (
                        <>
                           <div className="grid gap-6 md:grid-cols-[16rem_1fr]">
                              <div className="flex flex-col gap-3">
                                 {createRoleButton}
                                 <RoleList roles={roles} selectedId={role.id} isDirty={isDirty} onSelect={setSelectedId} onEdit={guard("permissions:update", editRoleDialog.open)} />
                              </div>
                              <div className="flex min-w-0 flex-col gap-3">
                                 <div className="flex flex-wrap items-end justify-between gap-2">
                                    <div>
                                       <h2 className="font-heading text-lg font-semibold">{role.name}</h2>
                                       {role.description && <p className="text-sm text-muted-foreground">{role.description}</p>}
                                    </div>
                                    {/* Jumlah centang saat ini (termasuk yang belum disimpan) dari semua permission */}
                                    <span className="rounded-full bg-primary/10 px-3 py-1 text-xs font-medium text-primary">
                                       {selectedDraft.size} dari {permissions.length} permission aktif
                                    </span>
                                 </div>
                                 <div className="overflow-hidden rounded-xl border border-[#ECECEF]">
                                    <PermissionMatrix permissions={permissions} value={selectedDraft} onChange={updateDraft} disabled={!can("permissions:update")} />
                                 </div>
                                 {/* Aksi untuk centang matrix, tepat di bawah tabelnya; hanya untuk yang boleh mengubah */}
                                 <Guard allow="permissions:update">
                                    <div className="flex items-center justify-between gap-4 pt-2">
                                       <div className="flex items-center gap-4">
                                          <Button variant="outline" disabled={!dirty} onClick={() => resetDialog.open(role)}>
                                             <RotateCcw />
                                             Reset
                                          </Button>
                                          {dirty && <p className="text-sm text-muted-foreground">Ada perubahan yang belum disimpan</p>}
                                       </div>
                                       <Button disabled={!dirty} onClick={() => saveDialog.open(role)}>
                                          <Save />
                                          Simpan
                                       </Button>
                                    </div>
                                 </Guard>
                              </div>
                           </div>
                        </>
                     ) : (
                        <div className="flex flex-col items-center gap-3 rounded-md border py-10 text-sm text-muted-foreground">
                           Belum ada role.
                           {createRoleButton}
                        </div>
                     )}
                  </TabsContent>

                  <TabsContent value="resources" className="flex flex-col gap-4 p-5">
                     <div className="flex items-center justify-between gap-4">
                        <p className="text-sm text-muted-foreground">
                           Setiap action pada resource menjadi satu permission, contoh <code className="font-mono">driver:create</code>
                        </p>
                        <Guard allow="permissions:create">
                           <Button onClick={() => createResourceDialog.open(null)}>
                              <Plus />
                              Tambah Resource
                           </Button>
                        </Guard>
                     </div>
                     <div className="overflow-hidden rounded-xl border border-[#ECECEF]">
                        <ResourceTable
                           permissions={permissions}
                           onEdit={guard("permissions:update", editResourceDialog.open)}
                           onDelete={guard("permissions:delete", deleteResourceDialog.open)}
                        />
                     </div>
                  </TabsContent>
               </Tabs>
               </section>
            </div>
         </div>

         {/* ===== Dialog role ===== */}
         <CreateRoleDialog
            key={`create-role-${createRoleDialog.key}`}
            open={createRoleDialog.isOpen}
            onOpenChange={createRoleDialog.onOpenChange}
            onCreated={(created) => setSelectedId(created.id)}
         />
         {editRoleDialog.data && (
            <EditRoleDialog
               key={`edit-role-${editRoleDialog.key}`}
               role={editRoleDialog.data}
               open={editRoleDialog.isOpen}
               onOpenChange={editRoleDialog.onOpenChange}
            />
         )}
         {saveDialog.data && (
            <SaveRolePermissionsDialog
               role={saveDialog.data}
               permissionIds={[...draftOf(saveDialog.data.id)]}
               open={saveDialog.isOpen}
               onOpenChange={saveDialog.onOpenChange}
               onSaved={() => saveDialog.data && clearDraft(saveDialog.data.id)}
            />
         )}
         {resetDialog.data && (
            <ResetRolePermissionsDialog
               role={resetDialog.data}
               open={resetDialog.isOpen}
               onOpenChange={resetDialog.onOpenChange}
               onReset={() => resetDialog.data && clearDraft(resetDialog.data.id)}
            />
         )}

         {/* ===== Dialog resource ===== */}
         <CreateResourceDialog
            key={`create-resource-${createResourceDialog.key}`}
            open={createResourceDialog.isOpen}
            onOpenChange={createResourceDialog.onOpenChange}
         />
         {editResourceDialog.data && (
            <EditResourceDialog
               key={`edit-resource-${editResourceDialog.key}`}
               resource={editResourceDialog.data}
               open={editResourceDialog.isOpen}
               onOpenChange={editResourceDialog.onOpenChange}
            />
         )}
         {deleteResourceDialog.data && (
            <DeleteResourceDialog
               resource={deleteResourceDialog.data}
               open={deleteResourceDialog.isOpen}
               onOpenChange={deleteResourceDialog.onOpenChange}
            />
         )}
      </AppMainLayout>
   );
}
