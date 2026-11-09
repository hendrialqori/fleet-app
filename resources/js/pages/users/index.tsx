import { useState } from "react";
import { format } from "date-fns";
import { Plus } from "lucide-react";
import { ConfirmDialog } from "@/components/confirm-dialog";
import { RowActionsMenu } from "@/components/row-actions-menu";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";
import { mockRoles, mockUserRoles, mockUsers, type User, type UserRole } from "@/data/rbac";
import AppMainLayout from "@/layouts/app/app-main-layout";
import { UserFormDialog, type UserFormValues } from "./components/user-form-dialog";

const nextId = (rows: { id: number }[]) => rows.reduce((max, row) => Math.max(max, row.id), 0) + 1;

export default function Page() {
   // Sementara di state lokal (hilang saat refresh) sampai endpoint users & user_roles tersedia.
   // Password tidak disimpan di sini; nanti dikirim ke backend untuk di-hash.
   const [users, setUsers] = useState<User[]>(mockUsers);
   const [userRoles, setUserRoles] = useState<UserRole[]>(mockUserRoles);
   const [editing, setEditing] = useState<User | null>(null);
   const [deleting, setDeleting] = useState<User | null>(null);

   const roles = mockRoles;
   const roleIdsOf = (userId: number) => userRoles.filter((row) => row.user_id === userId).map((row) => row.role_id);
   const toUserRoles = (userId: number, roleIds: number[]) => roleIds.map((roleId) => ({ user_id: userId, role_id: roleId }));

   const createUser = ({ name, email, roleIds }: UserFormValues) => {
      const id = nextId(users);
      setUsers((current) => [...current, { id, name, email, created_at: new Date().toISOString() }]);
      setUserRoles((current) => [...current, ...toUserRoles(id, roleIds)]);
   };

   const updateUser = (userId: number, { name, email, roleIds }: UserFormValues) => {
      setUsers((current) => current.map((user) => (user.id === userId ? { ...user, name, email } : user)));
      setUserRoles((current) => [...current.filter((row) => row.user_id !== userId), ...toUserRoles(userId, roleIds)]);
   };

   // Hapus user beserta baris user_roles-nya
   const deleteUser = (userId: number) => {
      setUsers((current) => current.filter((user) => user.id !== userId));
      setUserRoles((current) => current.filter((row) => row.user_id !== userId));
   };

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
                     {users.map((user) => {
                        const roleIds = roleIdsOf(user.id);
                        return (
                           <TableRow key={user.id}>
                              <TableCell className="font-medium">{user.name}</TableCell>
                              <TableCell>{user.email}</TableCell>
                              <TableCell>
                                 <div className="flex flex-wrap gap-1">
                                    {roles
                                       .filter((role) => roleIds.includes(role.id))
                                       .map((role) => (
                                          <Badge key={role.id} variant="secondary">{role.name}</Badge>
                                       ))}
                                 </div>
                              </TableCell>
                              <TableCell className="whitespace-nowrap">{format(new Date(user.created_at), "dd/MM/yyyy HH:mm:ss")}</TableCell>
                              <TableCell className="text-right">
                                 <RowActionsMenu label={user.name} onEdit={() => setEditing(user)} onDelete={() => setDeleting(user)} />
                              </TableCell>
                           </TableRow>
                        );
                     })}
                  </TableBody>
               </Table>
            </CardContent>
         </Card>

         {editing && (
            <UserFormDialog
               key={editing.id}
               open
               onOpenChange={(open) => !open && setEditing(null)}
               user={{ ...editing, roleIds: roleIdsOf(editing.id) }}
               users={users}
               roles={roles}
               title="Edit User"
               description="Ubah data akun dan role user"
               submitLabel="Simpan"
               onSubmit={(values) => updateUser(editing.id, values)}
            />
         )}
         <ConfirmDialog
            open={deleting !== null}
            onOpenChange={(open) => !open && setDeleting(null)}
            title="Hapus user?"
            description={`Akun ${deleting?.name} (${deleting?.email}) akan dihapus beserta role-nya. Aksi ini tidak dapat diurungkan.`}
            confirmLabel="Hapus"
            destructive
            onConfirm={() => deleting && deleteUser(deleting.id)}
         />
      </AppMainLayout>
   );
}
