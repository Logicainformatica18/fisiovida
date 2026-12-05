import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Check, Copy, Eye, EyeOff, Wand2 } from 'lucide-react';
import { useState } from 'react';

/**
 * Genera una contraseña aleatoria en el navegador (nunca viaja ni se guarda
 * en texto plano en el servidor más allá de la propia petición).
 * 14 caracteres sin símbolos confusos, con al menos una letra y un número.
 */
export function generatePassword(length = 14): string {
    const letters = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';
    const digits = '23456789';
    const all = letters + digits;
    const random = (max: number) => crypto.getRandomValues(new Uint32Array(1))[0] % max;

    for (;;) {
        const value = Array.from({ length }, () => all[random(all.length)]).join('');
        if (/[a-zA-Z]/.test(value) && /\d/.test(value)) return value;
    }
}

interface Props {
    password: string;
    confirmation: string;
    onChange: (password: string, confirmation: string) => void;
    errors: { password?: string; password_confirmation?: string };
}

/** Contraseña temporal + confirmación, con botón "Generar" y copiar. */
export function PasswordFields({ password, confirmation, onChange, errors }: Props) {
    const [visible, setVisible] = useState(false);
    const [copied, setCopied] = useState(false);

    const generate = () => {
        const value = generatePassword();
        onChange(value, value);
        setVisible(true);
        setCopied(false);
    };

    const copy = async () => {
        await navigator.clipboard.writeText(password);
        setCopied(true);
        setTimeout(() => setCopied(false), 2000);
    };

    return (
        <div className="grid gap-4 sm:grid-cols-2">
            <div className="grid gap-2 sm:col-span-2">
                <Label htmlFor="password">Contraseña temporal</Label>
                <div className="flex gap-2">
                    <Input
                        id="password"
                        type={visible ? 'text' : 'password'}
                        value={password}
                        onChange={(e) => onChange(e.target.value, confirmation)}
                        autoComplete="new-password"
                        placeholder="Mínimo 12 caracteres, con letras y números"
                    />
                    <Button type="button" variant="outline" size="icon" onClick={() => setVisible(!visible)} title="Mostrar u ocultar">
                        {visible ? <EyeOff /> : <Eye />}
                    </Button>
                    {password && (
                        <Button type="button" variant="outline" size="icon" onClick={copy} title="Copiar">
                            {copied ? <Check /> : <Copy />}
                        </Button>
                    )}
                    <Button type="button" variant="secondary" onClick={generate}>
                        <Wand2 /> <span className="hidden sm:inline">Generar</span>
                    </Button>
                </div>
                <InputError message={errors.password} />
            </div>
            <div className="grid gap-2 sm:col-span-2">
                <Label htmlFor="password_confirmation">Confirmar contraseña</Label>
                <Input
                    id="password_confirmation"
                    type={visible ? 'text' : 'password'}
                    value={confirmation}
                    onChange={(e) => onChange(password, e.target.value)}
                    autoComplete="new-password"
                />
                <InputError message={errors.password_confirmation} />
            </div>
            <p className="text-muted-foreground text-sm sm:col-span-2">
                Entrégale esta contraseña a la persona. Al iniciar sesión se le pedirá que la cambie por una propia.
            </p>
        </div>
    );
}
