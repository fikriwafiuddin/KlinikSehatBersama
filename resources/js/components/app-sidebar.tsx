import { Link, usePage } from "@inertiajs/react";
// import { BookOpen, FolderGit2 } from "lucide-react";
import AppLogo from "@/components/app-logo";
// import { NavFooter } from "@/components/nav-footer";
import { NavMain } from "@/components/nav-main";
import { NavUser } from "@/components/nav-user";
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from "@/components/ui/sidebar";
import { buildNavGroups } from "@/lib/navigation";
import { dashboard } from "@/routes";
import type { Auth } from "@/types";

// const footerNavItems: NavItem[] = [
//     {
//         title: "Repository",
//         href: "https://github.com/laravel/react-starter-kit",
//         icon: FolderGit2,
//     },
//     {
//         title: "Documentation",
//         href: "https://laravel.com/docs/starter-kits#react",
//         icon: BookOpen,
//     },
// ];

export function AppSidebar() {
    const { auth } = usePage<{ auth: Auth }>().props;
    const navGroups = buildNavGroups(auth.user.peran);

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain groups={navGroups} />
            </SidebarContent>

            <SidebarFooter>
                {/* <NavFooter items={footerNavItems} className="mt-auto" /> */}
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
