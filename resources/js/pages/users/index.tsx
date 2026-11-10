import { useState } from "react";
import { router } from "@inertiajs/react";
import { format } from "date-fns";
import { Plus } from "lucide-react";
import { ConfirmDialog } from "@/components/confirm-dialog";
import { RowActionsMenu } from "@/components/row-actions-menu";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";
import AppMainLayout from "@/layouts/app/app-main-layout";
import type { Role, SubmitHelpers, User } from "@/types/rbac";
import { UserFormDialog, type UserFormValues } from "./components/user-form-dialog";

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
   const [editing, setEditing] = useState<User | null>(null);
   const [deleting, setDeleting] = useState<User | null>(null);

   const createUser = (values: UserFormValues, helpers: SubmitHelpers) =>
      router.post(route("users.store"), toPayload(values), submitOptions(helpers));

   const updateUser = (user: User, values: UserFormValues, helpers: SubmitHelpers) =>
      router.put(route("users.update", user.id), toPayload(values), submitOptions(helpers));

   const deleteUser = (user: User) => router.delete(route("users.destroy", user.id), { preserveScroll: true });

   return (
      <AppMainLayout>
         <Card>
            <CardHeader>
               <CardTitle>User</CardTitle>
               <CardDescription>Kelola akun pengguna aplikasi beserta role-nya</CardDescription>
               <CardAction>
                  <UserFormDialog
                     users={users}
                     roles={roles}
                     title="Tambah User"
                     description="Buat akun baru dan tentukan role-nya"
                     submitLabel="Tambah"
                     onSubmit={createUser}
                     trigger={
                        <Button>
                           <Plus />
                           Tambah User
                        </Button>
                     }
                  />
               </CardAction>
            </CardHeader>
            <CardContent>
               <Table>
                  <TableHeader>
                     <TableRow>
                        <TableHead>Nama</TableHead>
                        <TableHead>Email</TableHead>
                        <TableHead>Role</TableHead>
                        <TableHead>Dibuat</TableHead>
                        <TableHead className="pr-5 text-right">Aksi</TableHead>
                     </TableRow>
                  </TableHeader>
                  <TableBody>
                     {users.length === 0 && (
                        <TableRow>
                           <TableCell colSpan={5} className="py-10 text-center text-muted-foreground">Belum ada user</TableCell>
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
                              {user.created_at ? format(new Date(user.created_at), "dd/MM/yyyy HH:mm:ss") : "-"}
                           </TableCell>
                           <TableCell className="text-right">
                              <RowActionsMenu label={user.name} onEdit={() => setEditing(user)} onDelete={() => setDeleting(user)} />
                           </TableCell>
                        </TableRow>
                     ))}
                  </TableBody>
               </Table>
            </CardContent>
         </Card>

         {editing && (
            <UserFormDialog
               key={editing.id}
               open
               onOpenChange={(open) => !open && setEditing(null)}
               user={editing}
               users={users}
               roles={roles}
               title="Edit User"
               description="Ubah data akun dan role user"
               submitLabel="Simpan"
               onSubmit={(values, helpers) => updateUser(editing, values, helpers)}
            />
         )}
         <ConfirmDialog
            open={deleting !== null}
            onOpenChange={(open) => !open && setDeleting(null)}
            title="Hapus user?"
            description={`Akun ${deleting?.name} (${deleting?.email}) akan dihapus beserta role-nya. Aksi ini tidak dapat diurungkan.`}
            confirmLabel="Hapus"
            destructive
            onConfirm={() => deleting && deleteUser(deleting)}
         />
      </AppMainLayout>
   );
}
