import { FormField } from '@/components/form-field';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Textarea } from '@/components/ui/Textarea';
import { useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { type FormEventHandler } from 'react';

/** Acción que exige un motivo (anular, revertir…), enviada por POST. */
export function ReasonDialog({
    url,
    title,
    description,
    confirmLabel,
    onClose,
    destructive = true,
}: {
    url: string;
    title: string;
    description: string;
    confirmLabel: string;
    onClose: () => void;
    destructive?: boolean;
}) {
    const { data, setData, post, processing, errors } = useForm({ reason: '' });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(url, { preserveScroll: true, onSuccess: onClose });
    };

    return (
        <Dialog open onOpenChange={(o) => !o && onClose()}>
            <DialogContent>
                <form onSubmit={submit} className="space-y-4">
                    <DialogHeader>
                        <DialogTitle>{title}</DialogTitle>
                        <DialogDescription>{description}</DialogDescription>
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
                        <Button type="button" variant="secondary" onClick={onClose}>
                            Cancelar
                        </Button>
                        <Button type="submit" variant={destructive ? 'destructive' : 'default'} disabled={processing}>
                            {processing && <LoaderCircle className="animate-spin" />}
                            {confirmLabel}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
