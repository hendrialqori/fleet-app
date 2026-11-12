import { useState } from "react";
import { router } from "@inertiajs/react";
import { format } from "date-fns";
import { BadgeCheck, BadgeX, Plus } from "lucide-react";
import { ConfirmDialog } from "@/components/confirm-dialog";
import { RowActionsMenu } from "@/components/row-actions-menu";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";
import { useDialogState } from "@/hooks/use-dialog-state";
import AppMainLayout from "@/layouts/app/app-main-layout";
import type { Role, SubmitHelpers, User } from "@/types/rbac";
import { CreateUserDialog } from "./components/create-user-dialog";
import { EditUserDialog } from "./components/edit-user-dialog";
import type { UserFormValues } from "./schema/user";

// Aksi yang butuh konfirmasi sebelum request dikirim
type UserAction = "verify" | "deactivate" | "delete";

type PageProps = {
   users: User[];
   roles: Role[];
};

// Bentuk body request sesuai App\Http\Requests\Rbac\UserRequest
const toPayload = ({ name, email, password, roleIds }: UserFormValues) => ({
   name,
   email,
   password: password ?? "",
   role_ids: roleIds,
});

const submitOptions = ({ close, setErrors }: SubmitHelpers) => ({
   preserveScroll: true,
   onSuccess: close,
   onError: setErrors,
});

export default function Page({ users, roles }: PageProps) {
   
   const createDialog = useDialogState<null>();
   const editDialog = useDialogState<User>();
   const confirmDialog = useDialogState<{ action: UserAction; user: User }>();
   const [pending, setPending] = useState(false);

   const createUser = (values: UserFormValues, helpers: SubmitHelpers) =>
      router.post(route("users.store"), toPayload(values), submitOptions(helpers));

   const updateUser = (user: User, values: UserFormValues, helpers: SubmitHelpers) =>
      router.put(route("users.update", user.id), toPayload(values), submitOptions(helpers));

   const confirmAction = (action: UserAction, user: User) => confirmDialog.open({ action, user });

   // Dialog konfirmasi tetap terbuka dengan spinner sampai request selesai
   const visitOptions = {
      preserveScroll: true,
      onStart: () => setPending(true),
      onFinish: () => {
         setPending(false);
         confirmDialog.close();
      },
   };

   const confirmConfigs: Record<UserAction, { title: string; description: (user: User) => string; label: string; destructive?: boolean; run: (user: User) => void }> = {
      verify: {
         title: "Verifikasi user?",
         description: (user) => `Akun ${user.name} (${user.email}) akan diaktifkan.`,
         label: "Verifikasi",
         run: (user) => router.post(route("users.verification.store", user.id), {}, visitOptions),
      },
      deactivate: {
         title: "Nonaktifkan user?",
         description: (user) => `Akun ${user.name} (${user.email}) akan dinonaktifkan dan kembali berstatus belum aktif.`,
         label: "Nonaktifkan",
         destructive: true,
         run: (user) => router.delete(route("users.verification.destroy", user.id), visitOptions),
      },
      delete: {
         title: "Hapus user?",
         description: (user) => `Akun ${user.name} (${user.email}) akan dihapus beserta role-nya. Aksi ini tidak dapat diurungkan.`,
         label: "Hapus",
         destructive: true,
         run: (user) => router.delete(route("users.destroy", user.id), visitOptions),
      },
   };

   const confirming = confirmDialog.data;
   const confirmConfig = confirming ? confirmConfigs[confirming.action] : null;

   return (
      <AppMainLayout>
         <Card>
            <CardHeader>
               <CardTitle>User</CardTitle>
               <CardDescription>Kelola akun pengguna aplikasi beserta role-nya</CardDescription>
               <CardAction>
                  <Button onClick={() => createDialog.open(null)}>
                     <Plus />
                     Tambah User
                  </Button>
               </CardAction>
            </CardHeader>
            <CardContent>
               <Table>
                  <TableHeader>
                     <TableRow>
                        <TableHead>Nama</TableHead>
                        <TableHead>Email</TableHead>
                        <TableHead>Role</TableHead>
                        <TableHead>Diverifikasi</TableHead>
                        <TableHead>Dibuat</TableHead>
                        <TableHead className="pr-5 text-right">Aksi</TableHead>
                     </TableRow>
                  </TableHeader>
                  <TableBody>
                     {users.length === 0 && (
                        <TableRow>
                           <TableCell colSpan={6} className="py-10 text-center text-muted-foreground">Belum ada user</TableCell>
                        </TableRow>
                     )}
                     {users.map((user) => (
                        <TableRow key={user.id}>
                           <TableCell className="font-medium">{user.name}</TableCell>
                           <TableCell>{user.email}</TableCell>
                           <TableCell>
                              <div className="flex flex-wrap gap-1">
                                 {roles
                                    .filter((role) => user.role_ids.includes(role.id))
                                    .map((role) => (
                                       <Badge key={role.id} variant="secondary">{role.name}</Badge>
                                    ))}
                              </div>
                           </TableCell>
                           <TableCell className="whitespace-nowrap">
                              {user.email_verified_at ? (
                                 format(new Date(user.email_verified_at), "dd/MM/yyyy HH:mm:ss")
                              ) : (
                                 <Badge variant="outline" className="text-muted-foreground">Belum aktif</Badge>
                              )}
                           </TableCell>
                           <TableCell className="whitespace-nowrap">
                              {user.created_at ? format(new Date(user.created_at), "dd/MM/yyyy HH:mm:ss") : "-"}
                           </TableCell>
                           <TableCell className="text-right">
                              <RowActionsMenu
                                 label={user.name}
                                 // Verifikasi untuk user belum aktif, Nonaktifkan untuk user yang sudah aktif
                                 actions={[
                                    user.email_verified_at
                                       ? { label: "Nonaktifkan", icon: <BadgeX />, onClick: () => confirmAction("deactivate", user) }
                                       : { label: "Verifikasi", icon: <BadgeCheck />, onClick: () => confirmAction("verify", user) },
                                 ]}
                                 onEdit={() => editDialog.open(user)}
                                 onDelete={() => confirmAction("delete", user)}
                              />
                           </TableCell>
                        </TableRow>
                     ))}
                  </TableBody>
               </Table>
            </CardContent>
         </Card>

         <CreateUserDialog
            key={`create-${createDialog.key}`}
            roles={roles}
            open={createDialog.isOpen}
            onOpenChange={createDialog.onOpenChange}
            onSubmit={createUser}
         />
         {editDialog.data && (
            <EditUserDialog
               key={`edit-${editDialog.key}`}
               user={editDialog.data}
               roles={roles}
               open={editDialog.isOpen}
               onOpenChange={editDialog.onOpenChange}
               onSubmit={(values, helpers) => editDialog.data && updateUser(editDialog.data, values, helpers)}
            />
         )}
         <ConfirmDialog
            title={confirmConfig?.title ?? ""}
            description={confirming && confirmConfig ? confirmConfig.description(confirming.user) : ""}
            confirmLabel={confirmConfig?.label ?? ""}
            destructive={confirmConfig?.destructive}
            open={confirmDialog.isOpen}
            onOpenChange={confirmDialog.onOpenChange}
            loading={pending}
            onConfirm={() => confirming && confirmConfig?.run(confirming.user)}
         />
      </AppMainLayout>
   );
}
