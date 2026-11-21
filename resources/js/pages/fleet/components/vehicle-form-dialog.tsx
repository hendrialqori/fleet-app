import { LoaderCircle, Truck } from 'lucide-react';
import { useState } from 'react';

import { PhotoField } from '@/components/photo-field';
import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Field, FieldDescription, FieldError, FieldGroup, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useFormErrors } from '@/hooks/use-form-errors';
import type { LocationOption } from '@/types/location';
import type { SubmitHelpers } from '@/types/rbac';
import type { Vehicle } from '@/types/vehicle';
import { normalizePlate, VEHICLE_ERROR_MAP, vehicleSchema, type VehicleFormField, type VehicleFormValues } from '../schema/vehicle';

// Nilai pilihan "Tanpa lokasi" (Select tidak menerima nilai string kosong)
const NO_LOCATION = 'none';

type VehicleFormDialogProps = {
    // null = tambah kendaraan baru
    vehicle: Vehicle | null;
    locations: LocationOption[];
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onSubmit: (values: VehicleFormValues, helpers: SubmitHelpers) => void;
};

// Isi form diambil dari kendaraan saat komponen dipasang; halaman memasang ulang (key) setiap dialog dibuka
export function VehicleFormDialog({ vehicle, locations, open, onOpenChange, onSubmit }: VehicleFormDialogProps) {
    const isEdit = vehicle !== null;
    const [values, setValues] = useState({
        plateNumber: vehicle?.plate_number ?? '',
        brandModel: vehicle?.brand_model ?? '',
        locationId: vehicle?.location_id ?? null,
        photo: null as File | null,
        removePhoto: false,
    });
    const form = useFormErrors<VehicleFormField>({ map: VEHICLE_ERROR_MAP });

    const change = (field: 'plateNumber' | 'brandModel', value: string) => {
        setValues((current) => ({ ...current, [field]: value }));
        form.clearError(field);
    };

    // Memilih file baru membatalkan tanda hapus; menghapus membuang file baru sekaligus foto lama
    const selectPhoto = (file: File) => {
        setValues((current) => ({ ...current, photo: file, removePhoto: false }));
        form.clearError('photo');
    };
    const removePhoto = () => {
        setValues((current) => ({ ...current, photo: null, removePhoto: true }));
        form.clearError('photo');
    };

    const handleSubmit = (event: React.FormEvent) => {
        event.preventDefault();
        const parsed = form.validate(vehicleSchema, values);
        if (!parsed) return;
        onSubmit(
            parsed,
            form.helpers(() => onOpenChange(false)),
        );
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{isEdit ? 'Edit Kendaraan' : 'Tambah Kendaraan'}</DialogTitle>
                    <DialogDescription>{isEdit ? 'Ubah data kendaraan' : 'Daftarkan kendaraan baru ke armada'}</DialogDescription>
                </DialogHeader>
                <form onSubmit={handleSubmit} noValidate>
                    <FieldGroup>
                        <Field data-invalid={!!form.errors.plateNumber}>
                            <FieldLabel htmlFor="vehicle-plate-number">Nomor polisi</FieldLabel>
                            <Input
                                id="vehicle-plate-number"
                                placeholder="Contoh: KB 8082 CG"
                                autoComplete="off"
                                className="uppercase placeholder:normal-case"
                                value={values.plateNumber}
                                aria-invalid={!!form.errors.plateNumber}
                                onChange={(event) => change('plateNumber', event.target.value)}
                                // Rapikan format saat field ditinggalkan, contoh "kb8082cg" -> "KB 8082 CG"
                                onBlur={(event) => setValues((current) => ({ ...current, plateNumber: normalizePlate(event.target.value) }))}
                                autoFocus
                            />
                            <FieldDescription>Huruf besar dan spasi dirapikan otomatis</FieldDescription>
                            {form.errors.plateNumber && <FieldError>{form.errors.plateNumber}</FieldError>}
                        </Field>
                        <Field data-invalid={!!form.errors.brandModel}>
                            <FieldLabel htmlFor="vehicle-brand-model">Merek & model</FieldLabel>
                            <Input
                                id="vehicle-brand-model"
                                placeholder="Contoh: Mitsubishi FE 71 N 4X2 MT"
                                value={values.brandModel}
                                aria-invalid={!!form.errors.brandModel}
                                onChange={(event) => change('brandModel', event.target.value)}
                            />
                            {form.errors.brandModel && <FieldError>{form.errors.brandModel}</FieldError>}
                        </Field>
                        <Field data-invalid={!!form.errors.locationId}>
                            <FieldLabel htmlFor="vehicle-location">Lokasi</FieldLabel>
                            <Select
                                value={values.locationId === null ? NO_LOCATION : String(values.locationId)}
                                onValueChange={(value) => {
                                    setValues((current) => ({ ...current, locationId: value === NO_LOCATION ? null : Number(value) }));
                                    form.clearError('locationId');
                                }}
                            >
                                <SelectTrigger id="vehicle-location" className="w-full" aria-invalid={!!form.errors.locationId}>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value={NO_LOCATION}>Tanpa lokasi</SelectItem>
                                    {locations.map((location) => (
                                        <SelectItem key={location.id} value={String(location.id)}>
                                            {location.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <FieldDescription>Lokasi cabang dikelola di menu Master Data &rsaquo; Lokasi</FieldDescription>
                            {form.errors.locationId && <FieldError>{form.errors.locationId}</FieldError>}
                        </Field>
                        <PhotoField
                            id="vehicle-photo"
                            file={values.photo}
                            currentUrl={values.removePhoto ? null : (vehicle?.photo_url ?? null)}
                            alt={`foto ${values.plateNumber || 'kendaraan'}`}
                            fallback={<Truck className="size-1/2" />}
                            error={form.errors.photo}
                            onSelect={selectPhoto}
                            onRemove={removePhoto}
                        />
                        <DialogFooter>
                            <DialogClose asChild>
                                <Button type="button" variant="outline">
                                    Batal
                                </Button>
                            </DialogClose>
                            <Button type="submit" disabled={form.processing}>
                                {form.processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                                <span>{isEdit ? 'Simpan' : 'Tambah'}</span>
                            </Button>
                        </DialogFooter>
                    </FieldGroup>
                </form>
            </DialogContent>
        </Dialog>
    );
}
