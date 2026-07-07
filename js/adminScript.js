document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar') || document.querySelector('.admin-sidebar');
    const mainContent = document.getElementById('mainContent') || document.querySelector('.admin-content');
    const adminContainer = document.querySelector('.admin-container');
    
    console.log('Sidebar:', sidebar);
    console.log('MainContent:', mainContent);
    
    if (sidebar && mainContent) {
        const isSmall = localStorage.getItem('sidebarCollapsed') === 'true';
        
        console.log('Stored sidebar state:', isSmall);
        
        if (isSmall) {
            sidebar.classList.add('small');
            mainContent.classList.add('small-sidebar');
            if (adminContainer) {
                adminContainer.classList.add('small-sidebar');
            }
        }
    } else {
        console.error('Sidebar or MainContent elements not found!');
    }
});

const sidebar = document.getElementById('sidebar');
const mainContent = document.getElementById('mainContent');
const adminContainer = document.querySelector('.admin-container');
const icon = document.getElementById('sidebarToggleIcon');
window.toggleSidebar = function() {
    console.log('toggleSidebar called');
    
    if (sidebar && mainContent) {
        console.log('Elements found, toggling sidebar');
        
        sidebar.classList.toggle('small');
        mainContent.classList.toggle('small-sidebar');
        
        if (adminContainer) {
            adminContainer.classList.toggle('small-sidebar');
        }
        
        const isSmall = sidebar.classList.contains('small');
        localStorage.setItem('sidebarCollapsed', isSmall);
        console.log('Sidebar new state:', isSmall);
    } else {
        console.error('Cannot toggle sidebar: elements not found');
        console.log('Sidebar element:', sidebar);
        console.log('MainContent element:', mainContent);
    }
};
