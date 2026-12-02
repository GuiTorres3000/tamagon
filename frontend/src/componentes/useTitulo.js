import { useEffect } from 'react';

// Atualiza o título da aba ao navegar entre páginas (a primeira carga já vem certa do index.php)
export default function useTitulo(titulo) {
  useEffect(() => {
    document.title = titulo ? titulo + ' | Tamagon' : 'Tamagon: batalhas por turnos com seu pet';
  }, [titulo]);
}
