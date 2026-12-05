import { FormField } from '@/components/form-field';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Textarea } from '@/components/ui/Textarea';
import { useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { type FormEventHandler } from 'react';

/** Eliminar (borrado lógico) con motivo obligatorio. */
export function DeleteDialog({ open, onOpenChange, url, what }: { open: boolean; onOpenChange: (o: boolean) => void; url: string; what: string }) {
    const { data, setData, delete: destroy, processing, errors } = useForm({ reason: '' });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        destroy(url, { onSuccess: () => onOpenChange(false) });
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <form onSubmit={submit} className="space-y-4">
                    <DialogHeader>
                        <DialogTitle>Eliminar {what}</DialogTitle>
                        <DialogDescription>Dejará de mostrarse, pero los datos se conservan. Indica el motivo.</DialogDescription>
                    </DialogHeader>
                    <FormField id="reason" label="Motivo" error={errors.reason} required>
                        <Textarea
                            id="reason"
                            rows={2}
                            className="w-full"
                            value={data.reason}
                            onChange={(e) => setData('reason', e.target.value)}
                            maxLength={500}
                        />
                    </FormField>
                    <DialogFooter className="gap-2">
                        <Button type="button" variant="secondary" onClick={() => onOpenChange(false)}>
                            Cancelar
                        </Button>
                        <Button type="submit" variant="destructive" disabled={processing}>
                            {processing && <LoaderCircle className="animate-spin" />}
                            Eliminar
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
