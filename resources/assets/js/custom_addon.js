import { registerAlumni } from './galumni'
import { registerHelloTeacher } from './ghello-teacher'
import { registerIncomeExpense } from './gincome-expense'
import { registerCertificate } from './gcertificate'
import { registerChat } from './gchat'
import { registerQuiz } from './gquiz'
import { registerVideoroom } from './gvideoroom'
import { registerInventory } from './ginventory'
import { registerTimetable } from './gtimetable'
import { registerTransport } from './gtransport'
import { registerWorkpermission } from './gworkpermission'
import { registerHelloteachers } from './ghelloteachers'
import { registerShortTermCourses } from './gshort-term-courses'
import { registerFees } from './gfees'
import { registerExam } from './gexam'

// later you can import:

export default function registerCustomAddon(app) {

    registerHelloTeacher(app)

    registerIncomeExpense(app)

    registerAlumni(app)

    registerCertificate(app)

    registerChat(app)

    registerQuiz(app)

    registerVideoroom(app)

    registerInventory(app)

    registerTimetable(app)

    registerTransport(app)

    registerHelloteachers(app)

    registerShortTermCourses(app)

    registerWorkpermission(app)

    registerFees(app)

    registerExam(app)

}
