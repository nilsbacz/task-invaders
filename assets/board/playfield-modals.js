import { Modal } from 'bootstrap';

export function createPlayfieldModals(content, onChange) {
    const openModals = new Set();
    let mountedModals = [];

    function trackModal(modal) {
        modal.addEventListener('show.bs.modal', () => {
            openModals.add(modal);
            onChange();
        });
        modal.addEventListener('hidden.bs.modal', () => {
            openModals.delete(modal);
            // Stack dialogs can open a task dialog during the same event.
            queueMicrotask(onChange);
        });
    }

    function bindStackItems(modal) {
        for (const item of modal.querySelectorAll('.task-stack-item[data-task-detail]')) {
            item.addEventListener('click', () => {
                const target = document.getElementById(item.dataset.taskDetail);
                if (target === null) {
                    return;
                }

                modal.addEventListener('hidden.bs.modal', () => Modal.getOrCreateInstance(target).show(), { once: true });
                Modal.getOrCreateInstance(modal).hide();
            });
        }
    }

    return {
        get isOpen() {
            return openModals.size > 0;
        },
        get elements() {
            return mountedModals;
        },
        mount() {
            mountedModals = Array.from(content.querySelectorAll(':scope > .modal'));

            for (const modal of mountedModals) {
                trackModal(modal);
                bindStackItems(modal);
                document.body.append(modal);
            }

        },
        unmount() {
            for (const modal of mountedModals) {
                Modal.getInstance(modal)?.dispose();
                modal.remove();
            }

            mountedModals = [];
        },
        show(id) {
            const modal = mountedModals.find((element) => element.id === id);
            if (modal !== undefined) {
                Modal.getOrCreateInstance(modal).show();
            }
        },
    };
}
