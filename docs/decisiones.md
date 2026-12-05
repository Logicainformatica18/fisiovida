# Decisiones tomadas durante el desarrollo

Decisiones que no estaban definidas y se resolvieron con la opción más simple y
segura. Cada una indica el módulo.

## Módulo 3 · Historia clínica

1. **Episodio cerrado = solo lectura.** Un episodio de alta o abandono no se edita
   ni recibe evaluaciones nuevas; si hay que corregirlo, el admin lo reabre.
2. **"Suyo" = profesional asignado.** Un episodio es del fisioterapeuta asignado
   (`physiotherapist_id`); una evaluación, de quien la realizó (`assessed_by`).
   El fisioterapeuta que crea un episodio queda asignado a sí mismo; solo el admin
   puede asignar otro profesional.
3. **Evaluaciones en episodios ajenos:** cualquier fisioterapeuta puede agregar una
   evaluación a un episodio abierto (reemplazos); la evaluación es suya.
4. **Historial de cambios de antecedentes:** visible para el admin y para quien
   registró los antecedentes por primera vez.
5. **Fuera de rango (ROM):** se marca en ámbar si los grados difieren del máximo
   normal en más de max(5°, 10 % del máximo). Es solo informativo.
6. **Eliminar** episodios y evaluaciones es borrado lógico con motivo (solo admin);
   no hay papelera ni restauración desde la interfaz (los datos se conservan).
7. **Revisiones:** se guarda el valor anterior aunque estuviera vacío, para que
   quede constancia de cuándo se completó un campo.
