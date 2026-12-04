<template>
    <div>
        <ul class="list-reset flex text-sm profile-tab flex-wrap">
            <!-- Notice Board, Homeworks, Time Table, Teachers, List Of Students, Attendance,
                 Events, Upcoming/Past Exams render via a Livewire tab-shell (class-quick-tabs,
                 one per portal) on both the admin and teacher Class Details pages -- these li's
                 just relay clicks to it over the bus so the whole page keeps one unified nav. -->
            <li v-if="mode === 'admin'" class="px-2 mx-1 lg:mx-2 md:mx-2 py-2 lg:py-3 md:py-2" v-bind:class="[{'active' : adminActiveTab === 'notice'}]">
                <a href="#" class="text-gray-700 font-medium" @click="setAdminQuickTab('notice')">Notice Board</a>
            </li>
            <li v-else class="px-2 mx-1 lg:mx-2 md:mx-2 py-2 lg:py-3 md:py-2" v-bind:class="[{'active' : teacherActiveTab === 'notice'}]">
                <a href="#" class="text-gray-700 font-medium" @click="setTeacherQuickTab('notice')">Notice Board</a>
            </li>

            <li v-if="mode === 'admin'" class="px-2 mx-1 lg:mx-2 md:mx-2  py-2 lg:py-3 md:py-2" v-bind:class="[{'active' : adminActiveTab === 'homework'}]">
                <a href="#" class="text-gray-700 font-medium" @click="setAdminQuickTab('homework')">Homeworks</a>
            </li>
            <li v-else class="px-2 mx-1 lg:mx-2 md:mx-2  py-2 lg:py-3 md:py-2" v-bind:class="[{'active' : teacherActiveTab === 'homework'}]">
                <a href="#" class="text-gray-700 font-medium" @click="setTeacherQuickTab('homework')">Homeworks</a>
            </li>

            <li v-if="mode === 'admin'" class="px-2 mx-1 lg:mx-2 md:mx-2 py-2 lg:py-3 md:py-2" v-bind:class="[{'active' : adminActiveTab === 'timetable'}]">
                <a href="#" class="text-gray-700 font-medium" @click="setAdminQuickTab('timetable')">Time Table</a>
            </li>
            <li v-else class="px-2 mx-1 lg:mx-2 md:mx-2 py-2 lg:py-3 md:py-2" v-bind:class="[{'active' : teacherActiveTab === 'timetable'}]">
                <a href="#" class="text-gray-700 font-medium" @click="setTeacherQuickTab('timetable')">Time Table</a>
            </li>
            <li v-if="mode === 'admin'" class="px-2 mx-1 lg:mx-2 md:mx-2 py-2 lg:py-3 md:py-2" v-bind:class="[{'active' : adminActiveTab === 'teachers'}]">
                <a href="#" class="text-gray-700 font-medium" @click="setAdminQuickTab('teachers')">Teachers</a>
            </li>
            <li v-else class="px-2 mx-1 lg:mx-2 md:mx-2 py-2 lg:py-3 md:py-2" v-bind:class="[{'active' : teacherActiveTab === 'teachers'}]">
                <a href="#" class="text-gray-700 font-medium" @click="setTeacherQuickTab('teachers')">Teachers</a>
            </li>
            <li v-if="mode === 'admin'" class="px-2 mx-1 lg:mx-2 md:mx-2 py-2 lg:py-3 md:py-2" v-bind:class="[{'active' : adminActiveTab === 'students'}]">
                <a href="#" class="text-gray-700 font-medium" @click="setAdminQuickTab('students')">List Of Students</a>
            </li>
            <li v-else class="px-2 mx-1 lg:mx-2 md:mx-2 py-2 lg:py-3 md:py-2" v-bind:class="[{'active' : teacherActiveTab === 'students'}]">
                <a href="#" class="text-gray-700 font-medium" @click="setTeacherQuickTab('students')">List Of Students</a>
            </li>
            <li v-if="mode === 'admin'" class="px-2 mx-1 lg:mx-2 md:mx-2 py-2 lg:py-3 md:py-2" v-bind:class="[{'active' : adminActiveTab === 'attendance'}]">
                <a href="#" class="text-gray-700 font-medium" @click="setAdminQuickTab('attendance')">Attendance</a>
            </li>
            <li v-else class="px-2 mx-1 lg:mx-2 md:mx-2 py-2 lg:py-3 md:py-2" v-bind:class="[{'active' : teacherActiveTab === 'attendance'}]">
                <a href="#" class="text-gray-700 font-medium" @click="setTeacherQuickTab('attendance')">Attendance</a>
            </li>

            <li v-if="gexamEnabled && mode === 'admin'" class="px-2 mx-1 lg:mx-2 md:mx-2 py-2 lg:py-3 md:py-2" v-bind:class="[{'active' : adminActiveTab === 'upcomingExams'}]">
                <a href="#" class="text-gray-700 font-medium" @click="setAdminQuickTab('upcomingExams')">Upcoming Exams</a>
            </li>
            <li v-else-if="gexamEnabled" class="px-2 mx-1 lg:mx-2 md:mx-2 py-2 lg:py-3 md:py-2" v-bind:class="[{'active' : teacherActiveTab === 'upcomingExams'}]">
                <a href="#" class="text-gray-700 font-medium" @click="setTeacherQuickTab('upcomingExams')">Upcoming Exams</a>
            </li>
            <li v-if="gexamEnabled && mode === 'admin'" class="px-2 mx-1 lg:mx-2 md:mx-2 py-2 lg:py-3 md:py-2" v-bind:class="[{'active' : adminActiveTab === 'pastExams'}]">
                <a href="#" class="text-gray-700 font-medium" @click="setAdminQuickTab('pastExams')">Past Exams</a>
            </li>
            <li v-else-if="gexamEnabled" class="px-2 mx-1 lg:mx-2 md:mx-2 py-2 lg:py-3 md:py-2" v-bind:class="[{'active' : teacherActiveTab === 'pastExams'}]">
                <a href="#" class="text-gray-700 font-medium" @click="setTeacherQuickTab('pastExams')">Past Exams</a>
            </li>
            <li v-if="mode === 'admin'" class="px-2 mx-1 lg:mx-2 md:mx-2 py-2 lg:py-3 md:py-2" v-bind:class="[{'active' : adminActiveTab === 'events'}]">
                <a href="#" class="text-gray-700 font-medium" @click="setAdminQuickTab('events')">Events</a>
            </li>
            <li v-else class="px-2 mx-1 lg:mx-2 md:mx-2 py-2 lg:py-3 md:py-2" v-bind:class="[{'active' : teacherActiveTab === 'events'}]">
                <a href="#" class="text-gray-700 font-medium" @click="setTeacherQuickTab('events')">Events</a>
            </li>
            <li v-if="gfeeEnabled" class="px-2 mx-1 lg:mx-2 md:mx-2 py-2 lg:py-3 md:py-2" v-bind:class="[{'active' : profile_tab === '10'}]">
                <a href="#" class="text-gray-700 font-medium" @click="setProfileTab('10')">Fees</a>
            </li>
            <li class="px-2 mx-1 lg:mx-2 md:mx-2 py-2 lg:py-3 md:py-2" v-bind:class="[{'active' : adminActiveTab === 'notes'}]" v-if="this.mode == 'admin'">
                <a href="#" class="text-gray-700 font-medium"  @click="setAdminQuickTab('notes')">Notes</a>
            </li>
            <li class="px-2 mx-1 lg:mx-2 md:mx-2 py-2 lg:py-3 md:py-2" v-bind:class="[{'active' : profile_tab === '12'}]">
                <a href="#" class="text-gray-700 font-medium"  @click="setProfileTab('12')">WallBoard</a>
            </li>
             <li v-if="gvideoroomEnabled && this.mode == 'admin'"  class="px-2 mx-1 lg:mx-2 md:mx-2 py-2 lg:py-3 md:py-2" v-bind:class="[{'active' : adminActiveTab === 'onlineClass'}]">
                <a href="#" class="text-gray-700 font-medium"  @click="setAdminQuickTab('onlineClass')">Online Class</a>
            </li>
            <li v-if="this.mode == 'admin'"  class="px-2 mx-1 lg:mx-2 md:mx-2 py-2 lg:py-3 md:py-2" v-bind:class="[{'active' : profile_tab === '14'}]">
                <a href="#" class="text-gray-700 font-medium"  @click="setProfileTab('14')">Groups</a>
            </li>
        </ul>
        <Teleport to="#class">
            <fees key="fees" :url="this.url" :id="this.id" :mode="this.mode"></fees>
            <wallBoard key="wallboard" :url="this.url" :id="this.id" :mode="this.mode" :auth_id="this.auth_id"></wallBoard>
            <groups key="groups"
                    :url="this.url"
                    :id="this.id"
                    :mode="this.mode">
            </groups>
        </Teleport>
        <Teleport to="#notes" v-if="mode !== 'admin'">
            <div class="px-3 overflow-x-scroll lg:overflow-x-auto md:overflow-x-auto py-3" v-bind:class="[this.profile_tab==11?'block' :'hidden']">
                <notes :url="this.url" :entity_id="this.id" entity_name="class" :school_id="this.school_id"></notes>
            </div>
        </Teleport>
        <conference v-if="gvideoroomEnabled && mode !== 'admin'" :url="this.url" :id="this.id" :mode="this.mode"></conference>
    </div>
</template>

<script>
    
    import { bus } from "../../../app";
    import PostList from '../../classwall/post/List';
    import fees from './fees';
    import wallBoard from './wallBoard';
    import notes from '../../notes';
    import conference from './conference';
    import groups from './groups';

    export default {
        props:['url' , 'id' , 'school_id' , 'mode' ,'auth_id'],
        data () {
            return {
                profile_tab:'1',
                adminActiveTab: 'notice',
                teacherActiveTab: 'notice',
                gtimetableEnabled: false,
                gexamEnabled: false,
                gfeeEnabled: false,
                gvideoroomEnabled: false,
            }
        },
        mounted() {
              this.gtimetableEnabled = window.AppConfig?.gtimetable_enabled ?? false;
              this.gexamEnabled = window.AppConfig?.gexam_enabled ?? false;
              this.gfeeEnabled = window.AppConfig?.gfee_enabled ?? false;
              this.gvideoroomEnabled = window.AppConfig?.gvideoroom_enabled ?? false;
            },

        components: {
            fees,
            notes,
            wallBoard,
            conference,
            groups
        },

        methods:
        {
            setProfileTab(val)
            {
                this.adminActiveTab = '';
                this.teacherActiveTab = '';
                this.profile_tab=val;
                bus.emit("dataProfileTab", this.profile_tab);
                bus.emit("adminQuickTab", '');
                bus.emit("teacherQuickTab", '');
            },

            setAdminQuickTab(tab)
            {
                this.adminActiveTab = tab;
                this.profile_tab = '0';
                bus.emit("dataProfileTab", this.profile_tab);
                bus.emit("adminQuickTab", tab);
            },

            setTeacherQuickTab(tab)
            {
                this.teacherActiveTab = tab;
                this.profile_tab = '0';
                bus.emit("dataProfileTab", this.profile_tab);
                bus.emit("teacherQuickTab", tab);
            }
        },

        created()
        {
            bus.emit("dataProfileTab", this.profile_tab);

            bus.on("dataProfileTab", data => {
                if(data!='')
                {
                    this.profile_tab=data;
                }
            });
        }
    }
</script>